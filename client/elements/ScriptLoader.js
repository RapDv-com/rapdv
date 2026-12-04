// Copyright (C) Konrad Gadzinowski

/**
 * Loads classic scripts, e.g. libraries exposing a global variable, only once
 */
export class ScriptLoader {
  static loadingScripts = new Map()

  /**
   * @param {string | URL} url
   * @returns {Promise<void>}
   */
  static load(url) {
    const scriptUrl = url.toString()
    if (!ScriptLoader.loadingScripts.has(scriptUrl)) {
      ScriptLoader.loadingScripts.set(scriptUrl, new Promise((resolve, reject) => {
        const script = document.createElement("script")
        script.src = scriptUrl
        script.onload = () => resolve()
        script.onerror = () => {
          ScriptLoader.loadingScripts.delete(scriptUrl)
          reject(new Error("Couldn't load script: " + scriptUrl))
        }
        document.head.appendChild(script)
      }))
    }
    return ScriptLoader.loadingScripts.get(scriptUrl)
  }
}
