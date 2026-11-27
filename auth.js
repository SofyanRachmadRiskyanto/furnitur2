document.querySelectorAll("[data-auth-form]").forEach((form) => {
  const password = form.elements.password;
  const passwordConfirm = form.elements["password-confirm"];
  if (passwordConfirm) {
    passwordConfirm.addEventListener("input", () => {
      passwordConfirm.setCustomValidity(
        passwordConfirm.value === password.value
          ? ""
          : "Kata sandi tidak sama."
      );
    });

    password.addEventListener("input", () => {
      passwordConfirm.dispatchEvent(new Event("input"));
    });
  }

});
