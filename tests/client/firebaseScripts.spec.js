import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'

const initializeApp = vi.fn()
let scripts
let loadFirebase

const finish = (outcome) => scripts.splice(0).forEach((script) => script[outcome]())

describe("Firebase's scripts", () => {
  beforeEach(async () => {
    scripts = []
    vi.spyOn(document.head, 'append').mockImplementation((script) => scripts.push(script))
    vi.stubGlobal('firebase', { initializeApp })
    vi.resetModules()
    ;({ loadFirebase } = await import('../../resources/js/modules/firebaseScripts.js'))
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.restoreAllMocks()
    initializeApp.mockReset()
  })

  it('are loaded once, also for several uploads', async () => {
    const uploads = [loadFirebase(), loadFirebase()]
    expect(scripts).toHaveLength(3)

    finish('onload')
    await Promise.all(uploads)
    await loadFirebase()

    expect(scripts).toHaveLength(0)
    expect(initializeApp).toHaveBeenCalledOnce()
  })

  it('are loaded again by the next upload when they could not be loaded', async () => {
    const failed = loadFirebase()
    finish('onerror')
    await expect(failed).rejects.toThrow('could not be loaded')

    const second = loadFirebase()
    expect(scripts).toHaveLength(3)
    finish('onload')
    await second
    expect(initializeApp).toHaveBeenCalledOnce()
  })
})
