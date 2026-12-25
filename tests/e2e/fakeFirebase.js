/**
 * Stands in for Firebase's scripts, which the page loads when a file is uploaded, so that nothing is uploaded for real.
 * `put` runs in the page, and gets the result of an upload that goes well.
 */
export const fakeFirebase = (page, put = async (uploaded) => uploaded) =>
  page.route('https://www.gstatic.com/firebasejs/**', (route) =>
    route.fulfill({
      contentType: 'text/javascript',
      body: `window.firebase = {
        initializeApp() {},
        auth: () => ({ signInWithCustomToken: async () => {} }),
        storage: () => ({
          setMaxUploadRetryTime() {},
          ref: () => ({
            child: () => ({ put: () => (${put})({ ref: { getDownloadURL: async () => 'https://example.com/fil.pdf' } }) }),
          }),
        }),
      }`,
    }),
  )
