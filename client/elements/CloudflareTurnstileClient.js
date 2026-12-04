// Copyright (C) Konrad Gadzinowski

import { ScriptLoader } from "./ScriptLoader.js"

const CONTAINER_SELECTOR = "#cloudFlareTurnslide"
const TURNSTILE_SCRIPT_URL = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit"

/**
 * Cloudflare Turnstile widget. The site key is read from the container's "data-sitekey" attribute,
 * which the server sets from CLOUDFLARE_TURNSLIDE_KEY_CLIENT.
 */
export class CloudflareTurnstileClient {
  static async init(theme = "light") {
    const container = document.querySelector(CONTAINER_SELECTOR)
    const siteKey = container?.dataset.sitekey?.trim()
    if (!siteKey) {
      return
    }

    await ScriptLoader.load(TURNSTILE_SCRIPT_URL)
    if (container.isConnected) {
      window.turnstile.render(container, { sitekey: siteKey, theme })
    }
  }
}
