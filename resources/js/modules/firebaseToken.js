import axios from 'axios'

/** The admin's sign-in to Firebase. It is only valid for an hour, so fetch it when it is needed. */
export async function firebaseToken() {
  const { data } = await axios.get('/admin/firebase-token')

  return data.token
}
