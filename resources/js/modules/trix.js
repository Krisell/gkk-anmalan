const URL = 'https://cdn.jsdelivr.net/npm/trix@1.3.1/dist/'

/** Loads the rich text editor, which only a few pages use. Its <trix-editor> starts working once it is loaded. */
export function loadTrix() {
  if (document.querySelector(`script[src^="${URL}"]`)) {
    return
  }

  document.head.append(
    Object.assign(document.createElement('link'), { rel: 'stylesheet', href: `${URL}trix.css` }),
    Object.assign(document.createElement('script'), { src: `${URL}trix.js` }),
  )
}
