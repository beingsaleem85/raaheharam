# External Links Network Audit Report

> **Execution Date:** 2026-10-24 18:04:00 PKT  
> **Request Method:** HTTP GET via Python urllib with standard browser User-Agent  
> **User-Agent:** `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36`  
> **Timeout:** 10.0 seconds per endpoint  
> **Status Classification:**  
> - `HTTP 200`: Reachable from this network  
> - `HTTP 403` / `HTTP 406`: Not verified from this network (WAF / anti-bot challenge)  
> - `URLError` / `Timeout`: Not verified from this network (unreachable or connection dropped)

---

## 1. Network Results Summary

| Target URL | HTTP Response | Network Verification Finding | Relevant Page / Context |
| :--- | :--- | :--- | :--- |
| `https://complaint.fia.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://dgip.gov.pk` | `HTTP 200` | Reachable from this network | `umrah-visa-documents-required` |
| `https://fbr.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://mora.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://visa.mofa.gov.sa` | `URLError (timed out)` | **Not verified from this network** (timed out) | `avoid-fake-umrah-agents-pakistan` (MOFA visa inquiry) |
| `https://www.haj.gov.sa` | `HTTP 200` | Reachable from this network | `hajj-vs-umrah`, `umrah-packages` |
| `https://www.moh.gov.sa` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
| `https://www.moh.gov.sa/.../Health-Regulations-Umrah-EN.pdf` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
| `https://www.nadra.gov.pk` | `HTTP 403` | **Not verified from this network** (WAF/Cloudflare 403) | `umrah-visa-documents-required` |
| `https://www.nusuk.sa` | `HTTP 406` | **Not verified from this network** (WAF 406 Not Acceptable) | `umrah-visa-from-pakistan` |
| `https://www.piac.com.pk` | `HTTP 200` | Reachable from this network | `air-ticketing` |
| `https://www.saudia.com` | `HTTP 200` | Reachable from this network | `air-ticketing` |
| `https://www.sbp.org.pk` | `HTTP 403` | **Not verified from this network** (WAF/Imperva 403) | `avoid-fake-umrah-agents-pakistan` |
| `https://www.who.int` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |

---

## 2. Unreachable & Challenged Endpoints Detail

1. **`visa.mofa.gov.sa` (Saudi Ministry of Foreign Affairs):**
   - Direct connection requests timed out after 10.0 seconds. The Saudi MOFA visa portal frequently geo-restricts automated or foreign non-residential IP ranges. It remains unverified whether this endpoint is actively accessible by human users in Pakistan without regional ISP routing.
2. **`nadra.gov.pk` and `sbp.org.pk`:**
   - Both returned `HTTP 403 Forbidden` to standard script GET requests due to government cloud firewall filtering.
3. **`nusuk.sa`:**
   - Returned `HTTP 406 Not Acceptable` due to header validation on incoming non-browser automated requests.
