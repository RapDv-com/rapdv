// Copyright (C) Konrad Gadzinowski

const FORMS_SELECTOR = ".needs-validation"
const SUBMIT_BUTTONS_SELECTOR = "button[type=submit]"
const VALIDATED_CLASS = "was-validated"
const SETUP_FLAG = "rapdvFormReady"

/**
 * Shows Bootstrap validation styles, and blocks submit buttons after sending a form
 */
export class Form {
  static setupForms() {
    for (const form of document.querySelectorAll(FORMS_SELECTOR)) {
      if (form.dataset[SETUP_FLAG]) {
        continue
      }
      form.dataset[SETUP_FLAG] = "true"

      // In Firefox the submit event can't be prevented, so validity is also checked on submit button click
      for (const button of form.querySelectorAll(SUBMIT_BUTTONS_SELECTOR)) {
        button.addEventListener("click", (event) => Form.validate(form, event), true)
      }

      form.addEventListener("submit", (event) => {
        if (!Form.validate(form, event)) {
          return
        }
        Form.blockSubmitButtons(form)
      }, true)
    }
  }

  static validate(form, event) {
    form.classList.add(VALIDATED_CLASS)
    if (form.checkValidity()) {
      return true
    }

    event.preventDefault()
    event.stopPropagation()
    return false
  }

  static blockSubmitButtons(form) {
    for (const button of form.querySelectorAll(SUBMIT_BUTTONS_SELECTOR)) {
      button.type = "button"
      button.disabled = true
    }
  }
}
