#!/bin/bash

# USSD Flow Test Script
# This script simulates a complete USSD purchase flow

BASE_URL="http://127.0.0.1:8000/ussd"
SESSION_ID="TEST-$(date +%s)"
PHONE_NUMBER="+260971234567"

echo "=========================================="
echo "USSD Showmax Bundle Purchase Test"
echo "=========================================="
echo "Session ID: $SESSION_ID"
echo "Phone: $PHONE_NUMBER"
echo ""

# Step 1: Initial request (shows main menu)
echo "Step 1: Getting main menu..."
RESPONSE1=$(curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=$SESSION_ID" \
  -d "phoneNumber=$PHONE_NUMBER" \
  -d "text=")
echo "$RESPONSE1"
echo ""
echo "---"
echo ""

# Step 2: Select bundle (option 1 - K20 bundle)
echo "Step 2: Selecting bundle 1 (K20)..."
RESPONSE2=$(curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=$SESSION_ID" \
  -d "phoneNumber=$PHONE_NUMBER" \
  -d "text=1")
echo "$RESPONSE2"
echo ""
echo "---"
echo ""

# Step 3: Select payment method (option 2 - Mobile Money)
echo "Step 3: Selecting payment method 2 (Mobile Money)..."
RESPONSE3=$(curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=$SESSION_ID" \
  -d "phoneNumber=$PHONE_NUMBER" \
  -d "text=1*2")
echo "$RESPONSE3"
echo ""
echo "---"
echo ""

# Step 4: Confirm purchase
echo "Step 4: Confirming purchase..."
RESPONSE4=$(curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=$SESSION_ID" \
  -d "phoneNumber=$PHONE_NUMBER" \
  -d "text=1*2*1")
echo "$RESPONSE4"
echo ""
echo "=========================================="
echo "Test completed!"
echo "=========================================="

