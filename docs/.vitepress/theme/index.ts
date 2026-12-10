import { h } from 'vue'
import DefaultTheme from 'vitepress/theme'
import AppActions from './AppActions.vue'
// Une seule source pour la page introuvable : docs/404.md, aussi affichée
// quand le routeur ne trouve pas une page (sinon VitePress montre son 404 en anglais).
import NotFoundContent from '../../404.md'
import './custom.css'

export default {
  extends: DefaultTheme,
  Layout: () =>
    h(DefaultTheme.Layout, null, {
      'home-hero-actions-after': () => h(AppActions),
      'not-found': () => h('div', { class: 'fz-not-found vp-doc' }, h(NotFoundContent)),
    }),
}
