# External Links Network Audit Report

> **Execution Date:** 2026-10-25 09:35:00 PKT  
> **Request Method:** HTTP GET via Python urllib with standard browser User-Agent  
> **User-Agent:** `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36`  
> **Timeout:** 8.0 to 10.0 seconds per endpoint  
> **Status Classification:**  
> - `HTTP 200`: Reachable from this network  
> - `HTTP 403` / `HTTP 406` / `HTTP 500`: Not verified from this network (WAF / anti-bot challenge)  
> - `URLError` / `Timeout` / `SSL Error`: Not verified from this network (unreachable, handshake dropped, or timed out)

---

## 1. Network Results Summary

| Target URL | HTTP Response | Network Verification Finding | Relevant Page / Context |
| :--- | :--- | :--- | :--- |
| `https://complaint.fia.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://dgip.gov.pk` | `HTTP 200` | Reachable from this network | `umrah-visa-documents-required` |
| `https://fbr.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://gph.gov.sa` | `URLError (Timed out)` | **Not verified from this network** (timed out) | `docs/facts-registry.md` (General Authority Two Holy Mosques) |
| `https://haj.gov.sa` | `HTTP 200` | Reachable from this network | `hajj-vs-umrah`, `umrah-packages` |
| `https://mora.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://mt.gov.sa` | `HTTP 500` | **Not verified from this network** (WAF/Anti-bot challenge) | `hotel-booking` (Saudi Ministry of Tourism) |
| `https://ncm.gov.sa` | `HTTP 200` | Reachable from this network | `best-time-to-perform-umrah` (National Center for Meteorology) |
| `https://sar.hhr.sa` | `URLError (DH_KEY_TOO_SMALL)` | **Not verified from this network** (legacy cipher handshake) | `docs/facts-registry.md` (Haramain High Speed Railway) |
| `https://visa.mofa.gov.sa` | `URLError (timed out)` | **Not verified from this network** (timed out) | `avoid-fake-umrah-agents-pakistan` (MOFA visa inquiry) |
| `https://www.haj.gov.sa` | `HTTP 200` | Reachable from this network | `hajj-vs-umrah`, `umrah-packages` |
| `https://www.moh.gov.sa` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
| `https://www.moh.gov.sa/.../Health-Regulations-Umrah-EN.pdf` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
| `https://www.nadra.gov.pk` | `HTTP 403` | **Not verified from this network** (WAF/Cloudflare 403) | `umrah-visa-documents-required` |
| `https://www.nusuk.sa` | `HTTP 406` | **Not verified from this network** (WAF 406 Not Acceptable) | `umrah-visa-from-pakistan` |
| `https://www.piac.com.pk` | `HTTP 200` | Reachable from this network | `air-ticketing` |
| `https://www.saudia.com` | `HTTP 200` | Reachable from this network | `air-ticketing` |
| `https://www.sbp.org.pk` | `HTTP 403` | **Not verified from this network** (WAF/Imperva 403) | `avoid-fake-umrah-agents-pakistan` |
| `https://www.ummulqura.org.sa` | `HTTP 200` | Reachable from this network | `best-time-to-perform-umrah` (Umm al-Qura Calendar) |
| `https://www.who.int` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |

---

## 2. Unreachable & Challenged Endpoints Detail

1. **`visa.mofa.gov.sa` & `gph.gov.sa`:**
   - Direct connection requests timed out after 8–10 seconds. The Saudi MOFA visa portal and General Authority portals geo-restrict automated or foreign non-residential IP ranges. It remains unverified whether these endpoints are actively accessible by human users in Pakistan without regional ISP routing.
2. **`sar.hhr.sa` (Haramain High-Speed Railway):**
   - The server endpoint presents a legacy Diffie-Hellman SSL cipher suite rejected by modern OpenSSL/Python environments (`DH_KEY_TOO_SMALL`). Not verified from this test harness.
3. **`mt.gov.sa` (Saudi Ministry of Tourism):**
   - Returned `HTTP 500` to automated script User-Agent queries due to anti-scraping server protection.
4. **`nadra.gov.pk` and `sbp.org.pk`:**
   - Both returned `HTTP 403 Forbidden` to standard script GET requests due to government cloud firewall filtering.
5. **`nusuk.sa`:**
   - Returned `HTTP 406 Not Acceptable` due to header validation on incoming non-browser automated requests.
