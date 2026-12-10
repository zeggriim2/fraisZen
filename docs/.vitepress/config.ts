import { defineConfig } from 'vitepress'

const isPublic = process.env.DOCS_PUBLIC === '1'

// TODO Task 2 : ces documents sont déplacés dans docs/dev/ ; retirer cette liste ensuite.
const LEGACY_ROOT_DOCS = [
  'agents.md',
  'ai-*.md',
  'alpine.md',
  'deployment.md',
  'existing-project.md',
  'extra-services.md',
  'functional-documentation.md',
  'mysql.md',
  'options.md',
  'production.md',
  'roadmap-produit.md',
  'technical-documentation.md',
  'tls.md',
  'troubleshooting.md',
  'updating.md',
  'xdebug.md',
]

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
    ...LEGACY_ROOT_DOCS,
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
      // Rempli à la Task 2.
      '/dev/': [],
    },
    search: {
      provider: 'local',
    },
  },
})
