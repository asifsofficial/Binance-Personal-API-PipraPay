# Binance Personal API Gateway for PipraPay

[![PipraPay](https://img.shields.io/badge/Platform-PipraPay-blue.svg)](https://piprapay.com)
[![Binance](https://img.shields.io/badge/Payment-Binance-yellow.svg)](https://binance.com)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D%207.4-777bb4.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-AGPL%20v3-orange.svg)](LICENSE)

A high-performance, automated payment gateway integration for accepting **Binance** payments on the **PipraPay** platform. This gateway leverages the Binance C2C/Transfer API to provide real-time payment verification using unique order numbers.

---

## 🌟 Key Features

*   **Automated Verification**: Automatically detects and verifies incoming Binance transfers using a unique "Order Number" system.
*   **Simple Checkout Flow**: Customers receive a unique 5-digit order number to include in their Binance payment notes for instant detection.
*   **QR Code Integration**: Support for custom Binance QR codes to simplify the payment process for mobile users.
*   **Manual Recovery System**: A robust fallback mechanism that allows users to verify their payment manually using the Binance **Order ID** if automated detection is delayed.
*   **Real-Time Status Scanning**: High-frequency API polling during the checkout process to ensure the fastest possible confirmation.
*   **Secure Authentication**: Signed API requests using HMACS-SHA256 headers for maximum security.
*   **Mobile-First Design**: A responsive, modern checkout interface optimized for both desktop and mobile Binance app users.

---

## 📋 Prerequisites

*   **PipraPay Core**: v1.0.0 or higher.
*   **PHP Version**: 7.4 or higher.
*   **Extensions**: `cURL`, `OpenSSL`, and `JSON` extensions must be enabled.
*   **Binance Account**: A valid Binance account with **API Management** enabled.
*   **API Permissions**: You need an API Key and Secret Key with "Read" permissions for transaction history.

---

## 🚀 Installation Guide

1.  **Extract Files**: Upload the `binance-personal-api` folder to your PipraPay installation at:
    `pp-content/plugins/payment-gateway/binance-personal-api/`
2.  **Activate Plugin**: Log in to your PipraPay Admin Panel, navigate to **Plugins**, and click **Activate** on the Binance Personal API gateway.
3.  **Basic Setup**: Go to **Gateway Settings** -> **Binance Personal API** to begin the configuration.

---

## ⚙️ Configuration Parameters

### 🏦 Gateway Information
*   **Display Name**: The name shown to customers (e.g., "Pay via Binance (Manual/Auto)").
*   **Category**: Set to **International** for global reach.
*   **Currency**: Fixed to **USD** or your preference (ensure it matches your Binance asset).

### 🔑 Binance Configuration
*   **Binance Email or ID**: Your public Binance email or Pay ID where customers should send funds.
*   **QR Code URL (Optional)**: A URL to your Binance payment QR code image for a faster user experience.
*   **API Key**: Your Binance API Key.
*   **Secret Key**: Your Binance Secret Key (used for signature generation).

---

## 🔄 How the Automation Works

1.  **Order Generation**: When a customer selects this gateway, the system generates a unique **Order Number** (e.g., `48364`).
2.  **Payment Instruction**: The customer is instructed to send the exact amount to your Binance account and include the **Order Number** in the **Notes/Remarks** field.
3.  **Auto-Detection**: Our gateway polls the Binance API every 8 seconds. It scans your recent C2C transaction history for a match on both the **Amount** and the **Order Note**.
4.  **Instant Confirmation**: Once found, the transaction is instantly marked as `completed` in PipraPay, and the user is redirected.

---

## 🔒 Security & Privacy

*   **Read-Only API**: This gateway only requires "Read" permissions. Your funds remain safe as "Withdrawal" or "Trade" permissions are **not** required.
*   **HMAC Signing**: All requests to Binance are signed using the `SHA256` HMAC algorithm with your Secret Key.
*   **Sanitized Inputs**: All user-provided data (like Order IDs) is sanitized before API processing to prevent injection attacks.

---

## 📄 Support & Documentation

*   **Binance API Docs**: [Binance API Reference](https://binance-docs.github.io/apidocs/spot/en/)
*   **Platform Support**: [PipraPay.com](https://piprapay.com)
*   **Gateway Developer**: [iPayees.com](https://ipayees.com)

---

Developed with ❤️ by **[iPayees Team](https://github.com/asifsofficial)** for the **PipraPay** community.