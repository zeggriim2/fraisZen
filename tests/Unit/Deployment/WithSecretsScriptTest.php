<?php

declare(strict_types=1);

/*
 * frankenphp/with-secrets.sh, point d'entrée de l'image de prod : lit les secrets dans Infisical.
 * Le script est exécuté pour de vrai, avec un faux binaire `infisical` placé en tête du PATH qui
 * journalise ses appels et simule `login` et `run`.
 */

const WITH_SECRETS_FAKE_CLI = <<<'SH'
    #!/bin/sh
    printf 'argv: %s\n' "$*" >> "$FAKE_LOG"
    case "$1" in
    login)
        printf 'login: client_id=%s client_secret=%s domain=%s\n' \
            "${INFISICAL_UNIVERSAL_AUTH_CLIENT_ID:-}" "${INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET:-}" "${INFISICAL_DOMAIN:-}" >> "$FAKE_LOG"
        if [ -n "${FAKE_LOGIN_FAIL:-}" ]; then
            echo 'unable to authenticate with universal auth' >&2
            exit 1
        fi
        if [ -n "${FAKE_EMPTY_TOKEN:-}" ]; then
            echo
        else
            echo fake-access-token
        fi
        ;;
    run)
        printf 'run: token=%s client_secret=%s\n' \
            "${INFISICAL_TOKEN:-}" "${INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET:-absent}" >> "$FAKE_LOG"
        if [ -n "${FAKE_RUN_FAIL:-}" ]; then
            echo 'unable to fetch secrets' >&2
            exit 1
        fi
        while [ "$#" -gt 0 ] && [ "$1" != '--' ]; do shift; done
        shift
        APP_SECRET=from-infisical
        MERCURE_JWT_SECRET=mercure-from-infisical
        export APP_SECRET MERCURE_JWT_SECRET
        exec "$@"
        ;;
    esac
    SH;

/**
 * @param array<string, string> $env       environnement du conteneur (remplace entièrement celui du test)
 * @param list<string>|null     $command   commande passée au script ; par défaut, affiche l'environnement final
 * @param list<string>          $emptyVars variables définies mais vides (proc_open ignore les valeurs vides :
 *                                         elles passent par `env NOM=`), comme le compose les fournit
 *
 * @return array{exit: int, stdout: string, stderr: string, log: string, env: array<string, string>}
 */
function runWithSecrets(array $env, ?array $command = null, bool $withCli = true, array $emptyVars = []): array
{
    $dir = sys_get_temp_dir().'/with-secrets-'.bin2hex(random_bytes(6));
    mkdir($dir.'/bin', 0o700, true);
    if ($withCli) {
        file_put_contents($dir.'/bin/infisical', WITH_SECRETS_FAKE_CLI);
        chmod($dir.'/bin/infisical', 0o700);
    }
    $log = $dir.'/calls.log';
    touch($log);

    $script = dirname(__DIR__, 3).'/frankenphp/with-secrets.sh';
    $process = proc_open(
        ['/usr/bin/env', ...array_map(static fn (string $name): string => $name.'=', $emptyVars), $script, ...($command ?? ['env'])],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $dir,
        ['PATH' => $dir.'/bin:/usr/local/bin:/usr/bin:/bin', 'FAKE_LOG' => $log] + $env,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('proc_open a échoué');
    }
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);

    $calls = (string) file_get_contents($log);
    array_map('unlink', glob($dir.'/bin/*') ?: []);
    unlink($log);
    rmdir($dir.'/bin');
    rmdir($dir);

    $finalEnv = [];
    if (null === $command) {
        foreach (explode("\n", trim($stdout)) as $line) {
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $finalEnv[$key] = $value;
            }
        }
    }

    return ['exit' => $exit, 'stdout' => $stdout, 'stderr' => $stderr, 'log' => $calls, 'env' => $finalEnv];
}

/** @return array<string, string> */
function infisicalConfig(): array
{
    return [
        'INFISICAL_UNIVERSAL_AUTH_CLIENT_ID' => 'client-id-test',
        'INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET' => 'client-secret-test',
        'INFISICAL_PROJECT_ID' => 'project-id-test',
        'INFISICAL_DOMAIN' => 'https://vault.example.test',
        'APP_SECRET' => 'from-dokploy',
    ];
}

it('démarre avec les variables du conteneur quand Infisical n\'est pas configuré', function () {
    $result = runWithSecrets(['APP_SECRET' => 'from-dokploy']);

    expect($result['exit'])->toBe(0)
        ->and($result['env']['APP_SECRET'])->toBe('from-dokploy')
        ->and($result['log'])->toBe('')
        ->and($result['stderr'])->toContain('Infisical non configuré');
});

it('traite des variables Infisical vides comme absentes', function () {
    $result = runWithSecrets(
        ['INFISICAL_DOMAIN' => 'https://vault.example.test', 'INFISICAL_ENVIRONMENT' => 'prod', 'APP_SECRET' => 'from-dokploy'],
        emptyVars: ['INFISICAL_UNIVERSAL_AUTH_CLIENT_ID', 'INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET', 'INFISICAL_PROJECT_ID'],
    );

    expect($result['exit'])->toBe(0)
        ->and($result['env'])->toHaveKey('INFISICAL_PROJECT_ID', '')
        ->and($result['env']['APP_SECRET'])->toBe('from-dokploy')
        ->and($result['log'])->toBe('');
});

it('conserve les arguments et le code de sortie de la commande en repli', function () {
    $result = runWithSecrets([], ['sh', '-c', 'printf "%s|" "$@"; exit 3', 'probe', 'un argument', 'deux']);

    expect($result['exit'])->toBe(3)
        ->and($result['stdout'])->toBe('un argument|deux|');
});

it('échoue si la configuration Infisical est incomplète', function () {
    $result = runWithSecrets(['INFISICAL_UNIVERSAL_AUTH_CLIENT_ID' => 'client-id-test', 'INFISICAL_DOMAIN' => 'https://vault.example.test']);

    expect($result['exit'])->toBe(1)
        ->and($result['stdout'])->toBe('')
        ->and($result['log'])->toBe('')
        ->and($result['stderr'])->toContain('configuration Infisical incomplète')
        ->and($result['stderr'])->toContain('INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET')
        ->and($result['stderr'])->toContain('INFISICAL_PROJECT_ID')
        ->and($result['stderr'])->not->toContain('client-id-test');
});

it('compte une variable vide comme manquante dans une configuration partielle', function () {
    $config = infisicalConfig();
    unset($config['INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET']);

    $result = runWithSecrets($config, emptyVars: ['INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET']);

    expect($result['exit'])->toBe(1)
        ->and($result['log'])->toBe('')
        ->and($result['stderr'])->toContain('INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET');
});

it('refuse de contacter Infisical sans domaine explicite', function () {
    $config = infisicalConfig();
    unset($config['INFISICAL_DOMAIN']);

    $result = runWithSecrets($config, emptyVars: ['INFISICAL_DOMAIN']);

    expect($result['exit'])->toBe(1)
        ->and($result['stdout'])->toBe('')
        ->and($result['log'])->toBe('')
        ->and($result['stderr'])->toContain('INFISICAL_DOMAIN');
});

it('accepte l\'ancien nom INFISICAL_API_URL pour le domaine', function () {
    $config = infisicalConfig();
    unset($config['INFISICAL_DOMAIN']);
    $config['INFISICAL_API_URL'] = 'https://vault.example.test/api';

    $result = runWithSecrets($config);

    expect($result['exit'])->toBe(0)
        ->and($result['env']['APP_SECRET'])->toBe('from-infisical');
});

it('échoue si la CLI infisical est absente de l\'image', function () {
    $result = runWithSecrets(infisicalConfig(), withCli: false);

    expect($result['exit'])->toBe(1)
        ->and($result['stdout'])->toBe('')
        ->and($result['stderr'])->toContain('CLI infisical introuvable');
});

it('échoue sans lancer la commande si l\'authentification échoue', function () {
    $result = runWithSecrets(infisicalConfig() + ['FAKE_LOGIN_FAIL' => '1']);

    expect($result['exit'])->toBe(1)
        ->and($result['stdout'])->toBe('')
        ->and($result['log'])->not->toContain('run:')
        ->and($result['stderr'])->toContain('authentification Infisical impossible auprès de https://vault.example.test')
        ->and($result['stderr'])->toContain('unable to authenticate');
});

it('échoue si Infisical renvoie un jeton vide', function () {
    $result = runWithSecrets(infisicalConfig() + ['FAKE_EMPTY_TOKEN' => '1']);

    expect($result['exit'])->toBe(1)
        ->and($result['stdout'])->toBe('')
        ->and($result['log'])->not->toContain('run:')
        ->and($result['stderr'])->toContain('jeton vide');
});

it('échoue sans lancer la commande si la lecture des secrets échoue', function () {
    $result = runWithSecrets(infisicalConfig() + ['FAKE_RUN_FAIL' => '1']);

    expect($result['exit'])->not->toBe(0)
        ->and($result['stdout'])->toBe('')
        ->and($result['stderr'])->toContain('unable to fetch secrets');
});

it('lance la commande avec les secrets Infisical, sans exposer jeton ni client secret', function () {
    $result = runWithSecrets(infisicalConfig());

    expect($result['exit'])->toBe(0)
        ->and($result['env']['APP_SECRET'])->toBe('from-infisical')
        ->and($result['env'])->not->toHaveKey('INFISICAL_TOKEN')
        ->and($result['env'])->not->toHaveKey('INFISICAL_UNIVERSAL_AUTH_CLIENT_ID')
        ->and($result['env'])->not->toHaveKey('INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET')
        ->and($result['env'])->not->toHaveKey('WITH_SECRETS_STAGE')
        // la CLI s'authentifie avec les identifiants de l'environnement…
        ->and($result['log'])->toContain('login: client_id=client-id-test client_secret=client-secret-test domain=https://vault.example.test')
        // …puis lit les secrets avec le jeton, passé par l'environnement et sans le client secret
        ->and($result['log'])->toContain('run: token=fake-access-token client_secret=absent')
        ->and($result['log'])->toContain('argv: run --projectId project-id-test --env prod --recursive --expand=false -- ')
        ->and($result['log'])->not->toMatch('/argv: .*(fake-access-token|client-secret-test)/');
});

it('lit l\'environnement Infisical demandé', function () {
    $result = runWithSecrets(infisicalConfig() + ['INFISICAL_ENVIRONMENT' => 'staging']);

    expect($result['exit'])->toBe(0)
        ->and($result['log'])->toContain('--env staging')
        ->and($result['stderr'])->toContain('environnement staging');
});

it('aligne les clés du hub Mercure sur le secret Mercure lu dans Infisical', function () {
    $result = runWithSecrets(infisicalConfig() + [
        'MERCURE_PUBLISHER_JWT_KEY' => 'ancienne-valeur-dokploy',
        'MERCURE_SUBSCRIBER_JWT_KEY' => '',
    ]);

    expect($result['exit'])->toBe(0)
        ->and($result['env']['MERCURE_JWT_SECRET'])->toBe('mercure-from-infisical')
        ->and($result['env']['MERCURE_PUBLISHER_JWT_KEY'])->toBe('mercure-from-infisical')
        ->and($result['env']['MERCURE_SUBSCRIBER_JWT_KEY'])->toBe('mercure-from-infisical');
});

it('conserve les arguments et le code de sortie de la commande avec Infisical', function () {
    $result = runWithSecrets(infisicalConfig(), ['sh', '-c', 'printf "%s|" "$@"; exit 4', 'probe', 'un argument', 'deux']);

    expect($result['exit'])->not->toBe(0)
        ->and($result['stdout'])->toBe('un argument|deux|');
});

it('exige une commande', function () {
    $result = runWithSecrets([], []);

    expect($result['exit'])->toBe(1)
        ->and($result['stderr'])->toContain('usage');
});
