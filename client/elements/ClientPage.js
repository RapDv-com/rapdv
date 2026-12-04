// Copyright (C) Konrad Gadzinowski

/**
 * Logic of a single page. The server marks the page with the same ID, using the "rapdv/ui/PageId" view.
 */
export class ClientPage {
  /**
   * @returns {string}
   */
  getPageId() {
    throw new Error("getPageId() needs to be implemented in " + this.constructor.name)
  }

  /**
   * Runs when the page is shown
   *
   * @param {Pjax} pjax
   */
  execute(pjax) {}

  /**
   * Runs before another page is shown
   */
  onPageClose() {}
}
