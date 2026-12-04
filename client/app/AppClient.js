// Copyright (C) Konrad Gadzinowski

import { PagesCtrl } from "../elements/PagesCtrl.js"
import { Form } from "../elements/Form.js"

// Pjax, NProgress and Bootstrap are loaded as global scripts by the "rapdv/layout/ClientLibraries" view
const PJAX_LINKS = 'a:not([target="_blank"]):not(.noPjax)[href], form.pjax'
const PJAX_REPLACED_ELEMENTS = ["title", 'meta[name="description"]', 'link[rel="canonical"]', "body > header", "body > main", "body > footer"]

/**
 * Starts the client side of the app: page changes without full reloads (Pjax), loading bar, forms and page logic
 */
export class AppClient {
  initiated = false
  pagesCtrl = new PagesCtrl()
  pjax = null

  /**
   * @param {() => void} [onPageLoaded] Runs after every page is shown
   */
  constructor(onPageLoaded) {
    this.onPageLoaded = onPageLoaded
  }

  /**
   * @param {import("../elements/ClientPage.js").ClientPage[]} pages
   */
  start(pages = []) {
    if (this.initiated) {
      return
    }
    this.initiated = true

    for (const page of pages) {
      this.pagesCtrl.addPage(page)
    }

    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", () => this.setupPjax())
    } else {
      this.setupPjax()
    }
  }

  setupPjax() {
    this.pjax = new window.Pjax({
      elements: PJAX_LINKS,
      selectors: PJAX_REPLACED_ELEMENTS,
      cacheBust: false
    })
    window.NProgress.configure({ parent: "body", showSpinner: false })
    this.pagesCtrl.setPjax(this.pjax)

    document.addEventListener("pjax:send", () => window.NProgress.start())
    document.addEventListener("pjax:complete", () => window.NProgress.done())
    document.addEventListener("pjax:error", () => window.NProgress.done())
    document.addEventListener("pjax:success", () => {
      window.NProgress.done()
      this.onPageShown()
    })

    this.onPageShown()
  }

  onPageShown() {
    this.pagesCtrl.setupPage()
    Form.setupForms()
    if (this.onPageLoaded) {
      this.onPageLoaded()
    }
  }
}
