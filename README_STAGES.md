# Stages Management Implementation Guide

## Database Setup

Run the SQL script to create the production_stages table:

1. Open SQL Server Management Studio (SSMS)
2. Connect to your SQLEXPRESS instance
3. Select the `wip_viros` database
4. Open the file: `setup_stages_table.sql`
5. Execute the script (F5)

## Features Implemented

### Database Table
- **production_stages**: Stores stage information with foreign key to production_parts
- Auto-incrementing ID
- Part number reference
- Stage number and name
- Active/inactive status
- Timestamps for created and updated dates
- Unique constraint on part_number + stage_number combination

### API Endpoints Created
- **create_stage.php**: Creates multiple stages for a selected part
- **get_stages.php**: Fetches all stages with part information
- **update_stage.php**: Updates stage information
- **delete_stage.php**: Soft deletes a stage (sets is_active = 0)
- **toggle_stage_status.php**: Toggles active/inactive status

### Frontend Features
- Select part from dropdown (shows real parts from database)
- Add multiple stages dynamically
- Each stage auto-numbered sequentially
- Real-time data loading from database
- CRUD operations with AJAX
- Status badges (Active/Inactive)
- Action buttons for each stage (Status toggle, Edit, Delete)
- Responsive table display

## Usage

1. Click "Create Stage" button
2. Select a part number from dropdown
3. Click "Add Stage" button to add stage inputs
4. Enter stage names
5. Click "Create Stage" to save to database
6. Stages will appear in the table grouped by part number

## Notes
- Stages are numbered automatically starting from 1
- Cannot have duplicate stage numbers for the same part
- Soft delete allows recovery of deleted stages
- All operations require user authentication
