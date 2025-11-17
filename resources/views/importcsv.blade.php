<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV Import Dashboard</title>
    <!-- Google Fonts for better typography -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            color: #333;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h1, h3 {
            text-align: center;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        form {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
        }

        input[type="file"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            width: 80%;
        }

        button {
            background-color: #3498db;
            color: #fff;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #2980b9;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #3498db;
            color: white;
            font-weight: 500;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        @media(max-width: 600px) {
            input[type="file"] {
                width: 100%;
            }

            th, td {
                font-size: 12px;
                padding: 8px;
            }

            button {
                width: 100%;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>CSV Import Dashboard</h1>

        <form action="{{ route('sales.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="file" name="csv_file" required>
            <button type="submit">Start Import</button>
        </form>

        <h3>Import Progress</h3>
        <table>
            <thead>
                <tr>
                    <th>Total Records</th>
                    <th>Processed</th>
                    <th>Successful</th>
                    <th>Failed</th>
                    <th>Execution Time</th>
                    <th>Memory Usages</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <!-- Dynamic rows will be added here -->
                 @if(isset($progressRecords) && $progressRecords)
                    <tr>
                        <td>{{ $progressRecords->total_rows }}</td>
                        <td>{{ $progressRecords->processed_rows }}</td>
                        <td>{{ $progressRecords->success_rows }}</td>
                        <td>{{ $progressRecords->failed_rows }}</td>
                        <td>{{ $progressRecords->execution_time }}</td>
                        <td>{{ $progressRecords->peak_memory_usage }}</td>
                        <td>
                            @if($progressRecords->status === 'completed')
                                <span style="color: green;">Completed</span>
                            @elseif($progressRecords->status === 'processing')
                                <span style="color: orange;">In Progress</span>
                            @else
                                <span style="color: red;">Failed</span>
                            @endif
                        </td>
                    </tr>
                @else
                    <tr>
                        <td colspan="6">No import records found.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</body>
</html>
