/**
 * `$ln(item)` in any template: a category/industry/location (anything with
 * `name` / `name_bn`) in the current language — `name_bn` on Bangla pages,
 * falling back to `name` when no Bangla name exists. Reads the locale ref
 * at render time, so it re-renders on a language switch.
 */
export default defineNuxtPlugin((nuxtApp) => {
  const i18n = nuxtApp.$i18n

  return {
    provide: {
      ln: (item) => {
        if (!item) return ''
        return i18n.locale.value === 'bn' ? item.name_bn || item.name : item.name
      },
    },
  }
})
