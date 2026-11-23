# PPM Work Order Assignment API Examples

This document provides examples for assigning technicians to PPM work orders.

## Base URL
```
http://your-domain.com/api/v1
```

## Authentication
All endpoints require authentication. Include the Bearer token in the Authorization header:
```
Authorization: Bearer {your_token}
```

---

## 1. Get Technicians for PPM Plan

Get all technicians (users with Technician role) assigned to the site of a specific PPM plan.

### Endpoint
```
GET /ppm-plans/{ppm_plan_id}/technicians
```

### URL Parameters
- `ppm_plan_id` (required): The ID of the PPM plan

### Query Parameters
- `department_id` (optional, integer): Filter technicians by department ID

### Description
- Retrieves the PPM plan and gets its `site_id`
- Finds all users assigned to that site via `site_memberships` pivot table
- Filters users by Technician role
- Optionally filters by department if `department_id` is provided
- Returns list of technicians

### Example Request
```http
GET /api/v1/ppm-plans/2/technicians
Authorization: Bearer {your_token}
```

### Example Request with Department Filter
```http
GET /api/v1/ppm-plans/2/technicians?department_id=3
Authorization: Bearer {your_token}
```

### Example Response (200 OK)
```json
{
  "data": [
    {
      "id": 5,
      "first_name": "Ahmed",
      "middle_name": "Mohamed",
      "last_name": "Ali",
      "full_name": "Ahmed Mohamed Ali",
      "email": "ahmed.ali@example.com",
      "phone": "+201234567890",
      "avatar_url": null,
      "status": 1,
      "site_id": 1,
      "site": {
        "id": 1,
        "name": {
          "en": "Sample Mall",
          "ar": "مول تجريبي"
        }
      },
      "assigned_sites": [],
      "department": null,
      "roles": [
        {
          "id": 4,
          "name": "technician",
          "guard_name": "web"
        }
      ],
      "permissions": [],
      "created_at": "2026-02-10 10:00:00",
      "updated_at": "2026-02-10 10:00:00"
    },
    {
      "id": 8,
      "first_name": "Mohamed",
      "middle_name": null,
      "last_name": "Hassan",
      "full_name": "Mohamed Hassan",
      "email": "mohamed.hassan@example.com",
      "phone": "+201234567891",
      "avatar_url": null,
      "status": 1,
      "site_id": 1,
      "site": {
        "id": 1,
        "name": {
          "en": "Sample Mall",
          "ar": "مول تجريبي"
        }
      },
      "assigned_sites": [],
      "department": null,
      "roles": [
        {
          "id": 4,
          "name": "technician",
          "guard_name": "web"
        }
      ],
      "permissions": [],
      "created_at": "2026-02-11 10:00:00",
      "updated_at": "2026-02-11 10:00:00"
    }
  ]
}
```

### Error Responses

#### 404 Not Found - PPM Plan Not Found
```json
{
  "message": "PPM plan not found"
}
```

#### 400 Bad Request - PPM Plan Has No Site
```json
{
  "message": "PPM plan has no site assigned"
}
```

---

## 2. Assign PPM Work Order to Technician

Assign a PPM work order to a technician.

### Endpoint
```
POST /work-orders/{work_order_id}/assign
```

### URL Parameters
- `work_order_id` (required): The ID of the PPM work order

### Request Body
```json
{
  "assigned_to": 5
}
```

### Request Body Fields
- `assigned_to` (required, integer): The ID of the user (technician) to assign the work order to. Must exist in `users` table.

### Description
- Validates that the work order exists
- Ensures the work order is of type PPM (not corrective)
- Checks site access authorization
- Assigns the work order to the specified technician
- Updates work order status to ASSIGNED
- Creates a work order assignment record
- Returns the updated work order

### Example Request
```http
POST /api/v1/work-orders/26/assign
Authorization: Bearer {your_token}
Content-Type: application/json

{
  "assigned_to": 5
}
```

### Example Response (200 OK)
```json
{
  "data": {
    "id": 26,
    "wo_number": "WO-2026-026",
    "ppm_number": "WO-2026-026",
    "ppm_plan_id": 2,
    "ppm_due_date": "2026-02-17",
    "ppm_name": {
      "en": "Test PPM Plan for Work Order Generation",
      "ar": "خطة PPM تجريبية لإنشاء أوامر العمل"
    },
    "frequency": 1,
    "opened_date": "2026-02-17 12:09:56",
    "due_by_date": "2026-02-17 23:59:59",
    "status": 2,
    "site_id": 1,
    "site": {
      "id": 1,
      "name": {
        "en": "Sample Mall",
        "ar": "مول تجريبي"
      }
    },
    "assigned_to": 5,
    "assigned_to_user": {
      "id": 5,
      "first_name": "Ahmed",
      "middle_name": "Mohamed",
      "last_name": "Ali",
      "full_name": "Ahmed Mohamed Ali",
      "email": "ahmed.ali@example.com"
    },
    "asset_id": 1,
    "asset": {
      "id": 1,
      "serial_number": "PUMP-4101",
      "name": {
        "en": "Booster Pump A",
        "ar": "مضخة تعزيز A"
      }
    },
    "description": "PPM: PPM-2026-TEST-002 – Test PPM Plan for Work Order Generation (due 2026-02-17)"
  },
  "message": "PPM work order assigned successfully"
}
```

### Error Responses

#### 404 Not Found - Work Order Not Found
```json
{
  "message": "Work order not found"
}
```

#### 400 Bad Request - Not a PPM Work Order
```json
{
  "message": "This endpoint is only for PPM work orders"
}
```

#### 403 Forbidden - No Site Access
```json
{
  "message": "You do not have access to this resource."
}
```

#### 422 Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "assigned_to": [
      "The assigned to field is required."
    ]
  }
}
```

---

## Postman Collection Examples

### 1. Get Technicians for PPM Plan

**Method:** `GET`  
**URL:** `{{base_url}}/api/v1/ppm-plans/2/technicians`  
**Headers:**
```
Authorization: Bearer {{token}}
Accept: application/json
```

**Pre-request Script:**
```javascript
// Set base_url variable if not set
if (!pm.environment.get("base_url")) {
    pm.environment.set("base_url", "http://localhost:8000");
}
```

**Tests:**
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has data array", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property('data');
    pm.expect(jsonData.data).to.be.an('array');
});

pm.test("All users have Technician role", function () {
    var jsonData = pm.response.json();
    jsonData.data.forEach(function(user) {
        var hasTechnicianRole = user.roles.some(function(role) {
            return role.name === 'technician';
        });
        pm.expect(hasTechnicianRole).to.be.true;
    });
});
```

---

### 2. Assign PPM Work Order to Technician

**Method:** `POST`  
**URL:** `{{base_url}}/api/v1/work-orders/26/assign`  
**Headers:**
```
Authorization: Bearer {{token}}
Content-Type: application/json
Accept: application/json
```

**Body (raw JSON):**
```json
{
  "assigned_to": 5
}
```

**Pre-request Script:**
```javascript
// Set base_url variable if not set
if (!pm.environment.get("base_url")) {
    pm.environment.set("base_url", "http://localhost:8000");
}

// You can set work_order_id and technician_id as environment variables
// pm.environment.set("work_order_id", 26);
// pm.environment.set("technician_id", 5);
```

**Tests:**
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has success message", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property('message');
    pm.expect(jsonData.message).to.include('assigned successfully');
});

pm.test("Work order is assigned to correct technician", function () {
    var jsonData = pm.response.json();
    var assignedToId = pm.environment.get("technician_id") || 5;
    pm.expect(jsonData.data.assigned_to).to.equal(parseInt(assignedToId));
});

pm.test("Work order status is ASSIGNED", function () {
    var jsonData = pm.response.json();
    // Status 2 = ASSIGNED (check WorkOrderStatusEnum)
    pm.expect(jsonData.data.status).to.equal(2);
});
```

---

## Complete Workflow Example

### Step 1: Get Technicians for PPM Plan
```http
GET /api/v1/ppm-plans/2/technicians
Authorization: Bearer {token}
```

**Response:** List of technicians available for assignment

### Step 2: Assign Work Order to Selected Technician
```http
POST /api/v1/work-orders/26/assign
Authorization: Bearer {token}
Content-Type: application/json

{
  "assigned_to": 5
}
```

**Response:** Updated work order with assignment details

---

## Notes

1. **Site Scoping:** 
   - Non-admin users can only see technicians from their accessible sites
   - Admin users can see technicians from all sites

2. **Work Order Type:**
   - The assign endpoint only works for PPM work orders (`work_order_type = PPM`)
   - Corrective work orders use a different endpoint: `/corrective-work-orders/{id}/assign`

3. **Assignment History:**
   - Each assignment creates a record in `work_order_assignments` table
   - The assignment history can be viewed via the `assignmentHistory` relationship

4. **Status Updates:**
   - Assigning a work order automatically sets its status to `ASSIGNED` (status = 2)
   - The `assigned_to` field is updated with the technician's user ID

5. **Authorization:**
   - Users must have access to the work order's site to assign it
   - Site access is checked via `authorizeSiteAccessFor()` method
