import Random from '@krisell/random'
import { loadFirebase } from './firebaseScripts.js'
import { firebaseToken } from './firebaseToken.js'

// A failed upload. A page that doesn't handle it gets a message from failedRequests.js.
export class UploadError extends Error {
  name = 'UploadError'
}

const FirebaseFileUpload = {
  async upload(data, extension) {
    try {
      const [token] = await Promise.all([firebaseToken(), loadFirebase()])
      await window.firebase.auth().signInWithCustomToken(token)

      const storage = window.firebase.storage()
      // When the connection is lost, Firebase otherwise keeps trying for ten minutes before it says that it failed.
      storage.setMaxUploadRetryTime(60000)

      const file = await storage
        .ref()
        .child(`/uploaded/${Random.randomString(30)}.${extension}`)
        .put(data, { cacheControl: 'public, max-age=31536000' })

      return await file.ref.getDownloadURL()
    } catch (error) {
      throw new UploadError(error.message, { cause: error })
    }
  },
}

export default FirebaseFileUpload
