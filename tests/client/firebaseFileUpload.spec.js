import axios from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import FirebaseFileUpload, { UploadError } from '../../resources/js/modules/FirebaseFileUpload.js'
import { loadFirebase } from '../../resources/js/modules/firebaseScripts.js'

vi.mock('../../resources/js/modules/firebaseScripts.js', () => ({ loadFirebase: vi.fn(async () => {}) }))

const URL = 'https://example.com/fil.pdf'

// Stands in for Firebase, where the given step fails.
function fakeFirebase(failingStep, error) {
  const step = (name, result) =>
    vi.fn(async () => {
      if (name === failingStep) {
        throw error
      }
      return result
    })
  const ref = { getDownloadURL: step('getDownloadURL', URL) }
  const signInWithCustomToken = step('signInWithCustomToken')

  vi.stubGlobal('firebase', {
    auth: () => ({ signInWithCustomToken }),
    storage: () => ({
      setMaxUploadRetryTime: () => {},
      ref: () => ({ child: () => ({ put: step('put', { ref }) }) }),
    }),
  })

  return { signInWithCustomToken }
}

const failedUpload = () => FirebaseFileUpload.upload('data', 'pdf').catch((error) => error)

describe('uploads to Firebase', () => {
  beforeEach(() => {
    vi.spyOn(axios, 'get').mockResolvedValue({ data: { token: 'token' } })
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.restoreAllMocks()
  })

  it('gives the address of the file', async () => {
    fakeFirebase()

    expect(await FirebaseFileUpload.upload('data', 'pdf')).toBe(URL)
  })

  it('signs in anew for each upload, since a sign-in is only valid for an hour', async () => {
    const { signInWithCustomToken } = fakeFirebase()
    axios.get.mockResolvedValueOnce({ data: { token: 'first' } }).mockResolvedValueOnce({ data: { token: 'second' } })

    await FirebaseFileUpload.upload('data', 'pdf')
    await FirebaseFileUpload.upload('data', 'pdf')

    expect(signInWithCustomToken.mock.calls).toEqual([['first'], ['second']])
  })

  it.each(['signInWithCustomToken', 'put', 'getDownloadURL'])('fails when %s fails', async (step) => {
    // The errors from Firebase's storage are not instances of Error.
    const cause = { code: 'some/code', message: 'Some error' }
    fakeFirebase(step, cause)

    const error = await failedUpload()

    expect(error).toBeInstanceOf(UploadError)
    expect(error).toMatchObject({ message: 'Some error', cause })
  })

  it('fails when the sign-in cannot be fetched', async () => {
    const cause = new Error('Request failed')
    fakeFirebase()
    axios.get.mockRejectedValue(cause)

    const error = await failedUpload()

    expect(error).toBeInstanceOf(UploadError)
    expect(error.cause).toBe(cause)
  })

  it("fails when Firebase's scripts are blocked", async () => {
    loadFirebase.mockRejectedValueOnce(new Error('firebase-app could not be loaded'))

    expect(await failedUpload()).toBeInstanceOf(UploadError)
  })
})
