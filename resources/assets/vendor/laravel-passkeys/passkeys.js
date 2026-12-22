import { WebAuthnAbortService as e, browserSupportsWebAuthn as t, browserSupportsWebAuthnAutofill as n, startAuthentication as r, startRegistration as i } from "../simplewebauthn/index.js";
// src/errors.ts
var a = class extends Error {
	constructor(e, t) {
		super(e), this.name = "PasskeyError", t && "cause" in t && (this.cause = t.cause);
	}
}, o = class extends a {
	constructor(e) {
		super("Passkeys are not supported in this browser.", e), this.name = "NotSupportedError";
	}
}, s = class extends a {
	constructor(e) {
		super("The passkey operation was cancelled.", e), this.name = "UserCancelledError";
	}
}, c = class extends a {
	constructor(e) {
		super("This device is already registered as a passkey.", e), this.name = "PasskeyExistsError";
	}
}, l = class extends a {
	constructor(e, t) {
		super(e), this.name = "ServerError", this.status = t;
	}
}, u = class extends a {
	constructor(e, t) {
		super(`Passkeys can't be used on ${e ?? "this domain"}. For local development, use localhost.`, t), this.name = "InvalidDomainError";
	}
}, d = class extends a {
	constructor(e, t, n) {
		super(t ? `The passkey request was redirected to ${e} instead of returning JSON.` : `The passkey request to ${e} did not return JSON.`, n), this.name = "UnexpectedResponseError", this.url = e, this.redirected = t;
	}
}, f = (e) => {
	if (e instanceof a) return e;
	if (!(e instanceof Error)) return new a("An unknown error occurred.", { cause: e });
	if (p(e)) return new u(h(), { cause: e });
	switch (e.name) {
		case "NotAllowedError": return new s({ cause: e });
		case "InvalidStateError": return new c({ cause: e });
		case "NotSupportedError": return new o({ cause: e });
		default: return new a(e.message, { cause: e });
	}
}, p = (e) => m(e) === "ERROR_INVALID_DOMAIN", m = (e) => "code" in e && typeof e.code == "string" ? e.code : void 0, h = () => typeof globalThis.location?.hostname == "string" && globalThis.location.hostname.length > 0 ? globalThis.location.hostname : void 0, g = {}, _ = (e) => {
	g = {
		...g,
		...e,
		fetch: {
			...g.fetch,
			...e.fetch,
			headers: {
				...g.fetch?.headers,
				...e.fetch?.headers
			}
		}
	};
}, v = () => typeof document > "u" ? null : y() || b(), y = () => {
	let e = document.querySelector("meta[name=\"csrf-token\"]");
	if (!e) return null;
	let t = e.getAttribute("content");
	return t ? {
		header: "X-CSRF-TOKEN",
		value: t
	} : null;
}, b = () => {
	let e = document.cookie.split("; ").find((e) => e.startsWith("XSRF-TOKEN="));
	if (!e) return null;
	let t = e.slice(11);
	return t ? {
		header: "X-XSRF-TOKEN",
		value: decodeURIComponent(t)
	} : null;
}, x = async (e) => {
	let t = await fetch(e, {
		method: "GET",
		headers: {
			Accept: "application/json",
			...g.fetch?.headers
		},
		credentials: g.fetch?.credentials ?? "same-origin"
	});
	return t.ok || await w(t), C(t);
}, S = async (e, t) => {
	let n = v(), r = {
		"Content-Type": "application/json",
		Accept: "application/json",
		...g.fetch?.headers
	};
	n && (r[n.header] = n.value);
	let i = await fetch(e, {
		method: "POST",
		headers: r,
		credentials: g.fetch?.credentials ?? "same-origin",
		body: JSON.stringify(t)
	});
	return i.ok || await w(i), C(i);
}, C = async (e) => {
	try {
		return await e.json();
	} catch (t) {
		throw new d(e.url, e.redirected, { cause: t });
	}
}, w = async (e) => {
	let t = `Request failed with status ${e.status}`;
	try {
		let n = await e.json();
		n && typeof n == "object" && "message" in n && typeof n.message == "string" && (t = n.message);
	} catch {}
	throw new l(t, e.status);
}, T = (e) => (typeof e == "function" ? e() : e) ?? !1, E = {
	registerOptions: "/user/passkeys/options",
	registerStore: "/user/passkeys",
	verifyOptions: "/passkeys/login/options",
	verifySubmit: "/passkeys/login"
}, D = {
	configure(e) {
		_(e);
	},
	isSupported() {
		return t();
	},
	async isAutofillSupported() {
		return n();
	},
	async register(e) {
		if (!this.isSupported()) throw new o();
		this.cancel();
		try {
			let t = O(e, {
				options: E.registerOptions,
				submit: E.registerStore
			}), { options: n } = await x(t.optionsRoute), r = await i({ optionsJSON: n }), a = {
				name: e.name,
				credential: r
			};
			return await S(t.submitRoute, a);
		} catch (e) {
			throw f(e);
		}
	},
	async verify(e = {}) {
		if (!this.isSupported()) throw new o();
		this.cancel();
		try {
			let t = O(e, {
				options: E.verifyOptions,
				submit: E.verifySubmit
			}), { options: n } = await x(t.optionsRoute), i = {
				credential: await r({ optionsJSON: n }),
				remember: T(e.remember)
			};
			return await S(t.submitRoute, i);
		} catch (e) {
			throw f(e);
		}
	},
	async autofill(e = {}) {
		if (this.isSupported() && await this.isAutofillSupported()) try {
			let t = O(e, {
				options: E.verifyOptions,
				submit: E.verifySubmit
			}), { options: n } = await x(t.optionsRoute), i = {
				credential: await r({
					optionsJSON: n,
					useBrowserAutofill: !0
				}),
				remember: T(e.remember)
			};
			return await S(t.submitRoute, i);
		} catch (e) {
			if (e instanceof Error && ["AbortError", "NotAllowedError"].includes(e.name)) return;
			throw f(e);
		}
	},
	cancel() {
		e.cancelCeremony();
	}
}, O = (e, t) => ({
	optionsRoute: e.routes?.options ?? t.options,
	submitRoute: e.routes?.submit ?? t.submit
});
export { o as a, l as c, f as d, u as i, d as l, E as n, a as o, T as r, c as s, D as t, s as u };
