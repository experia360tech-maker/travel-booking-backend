
#!/bin/bash

BASE_URL="http://127.0.0.1:8000/api/v1"

read -s -p "Enter your fresh API token: " TOKEN
echo ""

echo "1. Creating demo booking..."

BOOKING_RESPONSE=$(curl -s -X POST "$BASE_URL/flight-booking/bookings" \
-H "Accept: application/json" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer $TOKEN" \
-d '{"flight_id":"DEMO-FLT-001"}')

BOOKING_ID=$(echo "$BOOKING_RESPONSE" | python3 -c \
"import sys,json; print(json.load(sys.stdin)['data']['booking_id'])" 2>/dev/null)

if [ -z "$BOOKING_ID" ]; then
    echo "Booking creation failed:"
    echo "$BOOKING_RESPONSE"
    exit 1
fi

echo "Booking created: $BOOKING_ID"

echo ""
echo "2. Adding test passenger..."

PASSENGER_RESPONSE=$(curl -s -X POST \
"$BASE_URL/flight-booking/bookings/$BOOKING_ID/passengers" \
-H "Accept: application/json" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer $TOKEN" \
-d '{
    "passengers": [{
        "title": "Mr",
        "first_name": "Test",
        "last_name": "Passenger",
        "date_of_birth": "1995-05-10",
        "gender": "male",
        "email": "test@example.com",
        "phone": "9999999999",
        "passenger_type": "adult"
    }]
}')

PASSENGER_ID=$(echo "$PASSENGER_RESPONSE" | python3 -c '
import sys,json
d=json.load(sys.stdin)

def find_id(obj):
    if isinstance(obj, dict):
        if "id" in obj and ("first_name" in obj or "passenger_id" in obj):
            return obj["id"]
        for value in obj.values():
            result=find_id(value)
            if result is not None:
                return result
    elif isinstance(obj, list):
        for value in obj:
            result=find_id(value)
            if result is not None:
                return result
    return None

print(find_id(d) or "")
' 2>/dev/null)

if [ -z "$PASSENGER_ID" ]; then
    echo "Could not extract passenger ID. Response:"
    echo "$PASSENGER_RESPONSE"
    exit 1
fi

echo "Passenger created: $PASSENGER_ID"

echo ""
echo "3. Attempting to select occupied seat 3A..."

SEAT_RESPONSE=$(curl -s -w "\n%{http_code}" -X POST \
"$BASE_URL/flight-booking/bookings/$BOOKING_ID/seats" \
-H "Accept: application/json" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer $TOKEN" \
-d "{
    \"passenger_id\": $PASSENGER_ID,
    \"seat_number\": \"3A\"
}")

HTTP_CODE=$(echo "$SEAT_RESPONSE" | tail -n 1)
RESPONSE_BODY=$(echo "$SEAT_RESPONSE" | sed '$d')

echo ""
echo "HTTP Status: $HTTP_CODE"
echo "API Response:"
echo "$RESPONSE_BODY"

if [ "$HTTP_CODE" = "409" ]; then
    echo ""
    echo "SUCCESS: Duplicate seat selection was prevented."
else
    echo ""
    echo "CHECK REQUIRED: Expected HTTP 409, received $HTTP_CODE."
fi

unset TOKEN

