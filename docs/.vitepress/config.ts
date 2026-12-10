import { defineConfig } from 'vitepress'

const isPublic = process.env.DOCS_PUBLIC === '1'

export default defineConfig({
  title: 'FraisZen',
  description: 'Aide et documentation de FraisZen, le suivi de vos frais réels.',
  lang: 'fr-FR',
  base: '/aide/',
  cleanUrls: true,
  srcExclude: [
    'superpowers/**',
    'audits/**',
    'captures/**',
    'scripts/**',
    'tests/**',
    ...(isPublic ? ['dev/**'] : []),
  ],
  sitemap: {
    hostname: 'https://fraiszen.zeggriim.fr/aide/',
  },
  themeConfig: {
    nav: [
      { text: 'Guide', link: '/guide/demarrer' },
      ...(isPublic ? [] : [{ text: 'Technique', link: '/dev/' }]),
    ],
    sidebar: {
      '/guide/': [
        {
          text: 'Guide',
          items: [{ text: 'Démarrer', link: '/guide/demarrer' }],
        },
      ],
      '/dev/': [
        {
          text: 'Documentation technique',
          items: [
            { text: 'Sommaire', link: '/dev/' },
            { text: 'Architecture', link: '/dev/architecture' },
            { text: 'Contextes bornés', link: '/dev/contextes' },
            { text: 'API', link: '/dev/api' },
            { text: 'Frontend', link: '/dev/frontend' },
            { text: 'Docker Compose', link: '/dev/docker' },
            { text: 'Tests et qualité', link: '/dev/tests-et-qualite' },
            { text: 'CI/CD', link: '/dev/ci-cd' },
            { text: 'Sécurité', link: '/dev/securite' },
          ],
        },
        {
          text: 'Déploiement',
          items: [
            { text: 'Production (Dokploy)', link: '/dev/deploiement/deployment' },
            { text: 'Modèle Symfony Docker', link: '/dev/deploiement/production' },
          ],
        },
        {
          text: 'Docker (modèle Symfony)',
          collapsed: true,
          items: [
            { text: 'Options de build', link: '/dev/docker/options' },
            { text: 'TLS', link: '/dev/docker/tls' },
            { text: 'Xdebug', link: '/dev/docker/xdebug' },
            { text: 'MySQL', link: '/dev/docker/mysql' },
            { text: 'Alpine', link: '/dev/docker/alpine' },
            { text: 'Projet existant', link: '/dev/docker/existing-project' },
            { text: 'Services supplémentaires', link: '/dev/docker/extra-services' },
            { text: 'Mise à jour', link: '/dev/docker/updating' },
            { text: 'Dépannage', link: '/dev/docker/troubleshooting' },
          ],
        },
        {
          text: 'Contribuer',
          items: [
            { text: 'Conventions', link: '/dev/contribuer/conventions' },
            { text: 'Agents de codage', link: '/dev/contribuer/agents-ia/agents' },
            { text: 'Workflow agents IA', link: '/dev/contribuer/agents-ia/ai-agent-workflow' },
            { text: 'Agent Dev', link: '/dev/contribuer/agents-ia/ai-dev-agent' },
            { text: 'Agent Review', link: '/dev/contribuer/agents-ia/ai-review-agent' },
            { text: 'Checklist de review', link: '/dev/contribuer/agents-ia/ai-review-checklist' },
          ],
        },
        {
          text: 'Produit',
          items: [
            { text: 'Feuille de route', link: '/dev/produit/roadmap' },
            { text: 'Règles métier', link: '/dev/produit/regles-metier' },
          ],
        },
      ],
    },
    search: {
      provider: 'local',
    },
  },
})
