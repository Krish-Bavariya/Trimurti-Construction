(() => {
  const isFile = window.location.protocol === "file:";
  const AUTH_URL = isFile
    ? "http://localhost/WTL%20Project/user_auth.php"
    : new URL("user_auth.php", window.location.href).toString();

  const $ = (id) => document.getElementById(id);

  async function postAuth(action) {
    const payload = new FormData();
    payload.append("action", action);
    const res = await fetch(AUTH_URL, {
      method: "POST",
      body: payload,
      credentials: "same-origin",
    });
    return await res.json();
  }

  function setVisible(el, visible) {
    if (!el) return;
    el.style.display = visible ? "" : "none";
  }

  async function init() {
    const loginLi = $("nav-login-li");
    const signupLi = $("nav-signup-li");
    const myOrdersLi = $("nav-myorders-li");
    const userLi = $("nav-user-li");
    const logoutLi = $("nav-logout-li");
    const userNameEl = $("nav-username");
    const logoutBtn = $("nav-logout-btn");

    // If a page doesn't have the navbar widgets, do nothing.
    if (!loginLi && !signupLi && !myOrdersLi && !userLi && !logoutLi) return;

    try {
      const result = await postAuth("check");
      const loggedIn = !!result.logged_in;

      setVisible(loginLi, !loggedIn);
      setVisible(signupLi, !loggedIn);
      setVisible(myOrdersLi, loggedIn);
      setVisible(userLi, loggedIn);
      setVisible(logoutLi, loggedIn);

      if (loggedIn && userNameEl) {
        const name = result.user && result.user.name ? String(result.user.name) : "User";
        userNameEl.textContent = name;
      }

      if (logoutBtn) {
        logoutBtn.onclick = async (e) => {
          e.preventDefault();
          try {
            await postAuth("logout");
          } finally {
            window.location.href = "index.html";
          }
        };
      }
    } catch (e) {
      // If auth check fails, fall back to showing login/signup.
      setVisible(loginLi, true);
      setVisible(signupLi, true);
      setVisible(myOrdersLi, false);
      setVisible(userLi, false);
      setVisible(logoutLi, false);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();

