import { afterEach, describe, expect, it, vi } from 'vite-plus/test'
import FirebaseFileUpload, { UploadError } from '../../resources/js/modules/FirebaseFileUpload.js'

const URL = 'https://example.com/fil.pdf'

// Stands in for Firebase, where the given step fails.
function fakeFirebase(failingStep, error) {
  const step = (name, result) => async () => {
    if (name === failingStep) {
      throw error
    }
    return result
  }
  const ref = { getDownloadURL: step('getDownloadURL', URL) }

  vi.stubGlobal('firebase', {
    auth: () => ({ signInWithCustomToken: step('signInWithCustomToken') }),
    storage: () => ({
      setMaxUploadRetryTime: () => {},
      ref: () => ({ child: () => ({ put: step('put', { ref }) }) }),
    }),
  })
}

describe('uploads to Firebase', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('gives the address of the file', async () => {
    fakeFirebase()

    expect(await FirebaseFileUpload.upload('jwt', 'data', 'pdf')).toBe(URL)
  })

  it.each(['signInWithCustomToken', 'put', 'getDownloadURL'])('fails when %s fails', async (step) => {
    // The errors from Firebase's storage are not instances of Error.
    const cause = { code: 'some/code', message: 'Some error' }
    fakeFirebase(step, cause)

    const error = await FirebaseFileUpload.upload('jwt', 'data', 'pdf').catch((error) => error)

    expect(error).toBeInstanceOf(UploadError)
    expect(error).toMatchObject({ message: 'Some error', cause })
  })
})
