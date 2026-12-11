import { translate } from './translator'

export const i18nPlugin = {
  install(app) {
    app.config.globalProperties.translate = translate
  },
}
