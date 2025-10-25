# Database Integration Guide
## Fleet & Dispatch ↔️ Employees Connection

### Overview
This guide explains how the **Fleet & Dispatch** system is connected with the **Employees** management system through the database.

---

## 📊 Database Structure

### Tables Involved

#### 1. **employees** Table
Primary table for managing all employee records.
```sql
- employee_id (Primary Key)
- name
- email
- phone
- position
- department
- status (active/inactive)
- address
- driver_id (Foreign Key to drivers table)
- license_no
- driver_status (available/on-trip/inactive)
- created_at
```

#### 2. **drivers** Table
Legacy table for driver-specific information.
```sql
- driver_id (Primary Key)
- employee_id (Foreign Key to employees table)
- name
- email
- phone
- vehicle_id (Foreign Key to vehicles table)
- rating
```

#### 3. **trips** Table
Stores all trip/dispatch records.
```sql
- trip_id (Primary Key)
- driver_id (Foreign Key to drivers table)
- employee_id (Foreign Key to employees table)
- vehicle_id (Foreign Key to vehicles table)
- destination
- trip_date
- trip_time
- status (scheduled/ongoing/completed/cancelled)
- distance_km
- fuel_used
```

#### 4. **vehicles** Table
Stores vehicle information.
```sql
- vehicle_id (Primary Key)
- plate_no
- model
- type
- status (available/in-use/maintenance)
- capacity
- maintenance_status
```

---

## 🔗 How They Connect

### Relationship Diagram
```
employees ←→ drivers ←→ vehicles
    ↓
  trips
```

### Key Relationships:
1. **employees.driver_id** → **drivers.driver_id** (One-to-One)
2. **drivers.employee_id** → **employees.employee_id** (One-to-One)
3. **trips.employee_id** → **employees.employee_id** (Many-to-One)
4. **trips.driver_id** → **drivers.driver_id** (Many-to-One)
5. **trips.vehicle_id** → **vehicles.vehicle_id** (Many-to-One)
6. **drivers.vehicle_id** → **vehicles.vehicle_id** (Many-to-One)

---

## 🚀 Setup Instructions

### Step 1: Run Database Synchronization
Navigate to the synchronization script:
```
http://localhost/newTNVS/admin/sync_employees_drivers.php
```

This script will:
- ✅ Add necessary columns to link tables
- ✅ Sync existing driver records with employees
- ✅ Create database views for easy querying
- ✅ Update the trips table structure

### Step 2: Verify Tables
Check that the following columns exist:
- `employees.driver_id`
- `employees.license_no`
- `employees.driver_status`
- `drivers.employee_id`
- `trips.employee_id`

---

## 📝 Usage Examples

### Creating a New Employee Who is Also a Driver

**Via employees.php:**
1. Go to `admin/employees.php`
2. Click "Add New Employee"
3. Fill in employee details
4. Set position as "Driver"
5. Add license number if applicable
6. Save

The system will automatically handle the driver relationship.

### Assigning a Trip to an Employee

**Via Fleet&Dispatch.php:**
1. Go to `admin/Fleet&Dispatch.php`
2. Click "Add New Trip"
3. Select employee from dropdown (shows all active employees)
4. Select vehicle
5. Fill in trip details
6. Save

The system automatically:
- Links the trip to the employee
- Links the trip to the driver record (if employee is a driver)
- Updates vehicle status

---

## 🔍 Database Views

### employee_driver_view
A convenient view that combines employee and driver data:

```sql
SELECT * FROM employee_driver_view;
```

Returns:
- All employee information
- Associated driver information
- Assigned vehicle details
- Driver ratings and status

**Usage in PHP:**
```php
$sql = "SELECT * FROM employee_driver_view WHERE employee_status = 'active'";
$result = $conn->query($sql);
```

---

## 📂 File Structure

### Key Files:
- **`employees.php`** - Employee management interface
- **`employee_crud.php`** - Employee CRUD operations
- **`Fleet&Dispatch.php`** - Trip/dispatch management interface
- **`trip_crud.php`** - Trip CRUD operations (updated to handle employees)
- **`sync_employees_drivers.php`** - Database synchronization script

---

## 🔧 How It Works

### When Creating a Trip:

1. **User selects an employee** from the dropdown in Fleet&Dispatch.php
2. **System checks** if the selected ID is an employee_id or driver_id
3. **If employee_id:**
   - Retrieves associated driver_id (if exists)
   - Stores both employee_id and driver_id in trips table
4. **If driver_id:**
   - Stores driver_id in trips table
   - Leaves employee_id as NULL (for backward compatibility)

### When Displaying Trips:

The query uses `COALESCE` to show the correct name:
```sql
SELECT COALESCE(e.name, d.name, u.username) as employee_name
FROM trips t
LEFT JOIN employees e ON t.employee_id = e.employee_id
LEFT JOIN drivers d ON t.driver_id = d.driver_id
LEFT JOIN users u ON t.driver_id = u.id
```

This ensures trips display correctly regardless of whether they use:
- New employee system
- Legacy driver system
- User accounts

---

## ✅ Benefits of This Integration

1. **Unified Employee Management** - All employees in one place
2. **Backward Compatibility** - Existing driver records still work
3. **Flexible Assignment** - Assign trips to any employee
4. **Better Reporting** - Combined employee and driver data
5. **Data Integrity** - Proper foreign key relationships

---

## 🛠️ Troubleshooting

### Issue: Employees not showing in Fleet&Dispatch dropdown
**Solution:** 
1. Run `sync_employees_drivers.php`
2. Check that employees have `status = 'active'`

### Issue: Trip creation fails
**Solution:**
1. Verify `trips` table has `employee_id` column
2. Check that selected employee exists
3. Verify vehicle is available

### Issue: Employee and driver data not synced
**Solution:**
1. Re-run `sync_employees_drivers.php`
2. Check database foreign key constraints

---

## 📞 Support

For issues or questions:
1. Check the database structure matches this guide
2. Verify all files are updated
3. Run the sync script again
4. Check PHP error logs for detailed error messages

---

## 🔄 Migration Notes

### From Old System:
- Old trips using `driver_id` only will continue to work
- Gradually migrate to using `employee_id` for new trips
- Both systems work simultaneously during transition

### Data Integrity:
- Foreign key constraints ensure data consistency
- Cascading updates maintain relationships
- NULL values allowed for backward compatibility

---

**Last Updated:** October 25, 2025
**Version:** 1.0
