// Copyright (C) Konrad Gadzinowski

const PAGE_ID_SELECTOR = "#pageId"

/**
 * Runs the logic of the current page, based on its page ID
 */
export class PagesCtrl {
  /** @type {import("./ClientPage.js").ClientPage[]} */
  pages = []
  currentPage = null
  pjax = null

  addPage(page) {
    this.pages.push(page)
  }

  setPjax(pjax) {
    this.pjax = pjax
  }

  getCurrentPageId() {
    return this.currentPage ? this.currentPage.getPageId() : ""
  }

  setupPage() {
    this.closePage()
    this.currentPage = this.executeCurrentPageLogic()
  }

  closePage() {
    if (this.currentPage) {
      this.currentPage.onPageClose()
      this.currentPage = null
    }
  }

  executeCurrentPageLogic() {
    const pageIdElement = document.querySelector(PAGE_ID_SELECTOR)
    if (!pageIdElement) {
      return null
    }

    const pageId = pageIdElement.textContent.trim()
    pageIdElement.remove()

    const page = this.pages.find((page) => page.getPageId() === pageId)
    if (!page) {
      return null
    }

    page.execute(this.pjax)
    return page
  }
}
