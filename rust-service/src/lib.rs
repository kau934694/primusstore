//! Kontrak Rust — skema serde (mirror `docs/kontrak-rust.json`).
//! `#![deny(unsafe_code)]` di sini sesuai rules §2.2 & tech_task.md T-BE-01.
#![deny(unsafe_code)]

/// Request endpoint `/search` (SearchSvc, S-RS-02).
#[derive(Debug, Clone, Default, serde::Serialize, serde::Deserialize)]
pub struct SearchRequest {
    pub q: Option<String>,
    pub category: Option<u64>,
    pub difficulty: Option<String>,
    pub material: Option<String>,
    pub min_price: Option<u64>,
    pub max_price: Option<u64>,
    pub in_stock: Option<bool>,
    #[serde(default = "default_page")]
    pub page: u32,
    #[serde(default = "default_per_page")]
    pub per_page: u32,
}

fn default_page() -> u32 {
    1
}
fn default_per_page() -> u32 {
    24
}

/// Item hasil pencarian (subset dari `ProductListItem`).
#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
pub struct SearchResultItem {
    pub id: u64,
    pub name: String,
    pub price: u64,
    pub weight_grams: u32,
    pub category_id: u64,
    pub in_stock: bool,
}

#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
pub struct SearchResultMeta {
    pub total: u64,
    pub page: u32,
    pub per_page: u32,
}

/// Response endpoint `/search`.
#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
pub struct SearchResponse {
    pub data: Vec<SearchResultItem>,
    pub meta: SearchResultMeta,
}

/// Request endpoint `/webhook/payment` (S-RS-04).
#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
pub struct PaymentWebhookRequest {
    pub order_no: String,
    pub amount: u64,
    /// Dedup key untuk idempotensi (R2).
    pub reference: String,
    pub verified_by: Option<String>,
}

#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
#[serde(rename_all = "lowercase")]
pub enum WebhookResult {
    Accepted,
    Duplicate,
    Rejected,
}

/// Response endpoint `/webhook/payment`.
#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
pub struct PaymentWebhookResponse {
    pub status: WebhookResult,
}

/// Error response Rust (di luar 2xx/4xx).
#[derive(Debug, Clone, serde::Serialize, serde::Deserialize)]
pub struct RustError {
    pub code: String,
    pub message: String,
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn search_request_serializes() {
        let req = SearchRequest {
            q: Some("Rubik".into()),
            ..Default::default()
        };
        let json = serde_json::to_string(&req).unwrap();
        assert!(json.contains("Rubik"));
    }

    #[test]
    fn webhook_result_serializes_lowercase() {
        let resp = PaymentWebhookResponse {
            status: WebhookResult::Accepted,
        };
        let json = serde_json::to_string(&resp).unwrap();
        assert!(json.contains("accepted"));
    }
}
