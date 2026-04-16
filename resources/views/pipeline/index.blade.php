<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pipeline Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
</head>
<body class="bg-gray-100 min-h-screen p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">🚀 Data Pipeline Monitor</h1>
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 flex items-center gap-4">
                <button onclick="updateLogs()" class="p-2 hover:bg-gray-100 rounded-full transition" title="Refresh Data">
                    <svg id="refresh-icon" class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                </button>
                <form action="{{ route('pipeline.upload') }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-4">
                    @csrf
                    <input type="file" name="file" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" required>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-full font-medium hover:bg-blue-700 transition">Upload to NAS</button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-4 font-semibold text-gray-700">File Info</th>
                        <th class="px-6 py-4 font-semibold text-gray-700">Data Location</th>
                        <th class="px-6 py-4 font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-4 font-semibold text-gray-700">Last Update</th>
                        <th class="px-6 py-4 font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody id="log-table-body" class="divide-y">
                    @forelse($logs as $log)
                        @php
                            $hasDb = isset($log->metadata['db_table']);
                            $hasParquet = (bool) $log->parquet_path;
                        @endphp
                        <tr id="log-{{ $log->id }}" class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $log->file_name }}</div>
                                <div class="text-[10px] text-gray-400 font-mono mt-1">{{ basename($log->original_path) }}</div>
                                <div class="mt-1 text-xs text-gray-500"><span class="font-semibold">{{ $log->file_type }}</span> • {{ $log->row_count }} rows</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $log->original_path ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-gray-100 text-gray-400' }}">NAS</span>
                                    <span class="text-gray-300">→</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $hasParquet ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-gray-100 text-gray-400' }}">PARQUET</span>
                                    <span class="text-gray-300">→</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $hasDb ? 'bg-orange-100 text-orange-700 border border-orange-200' : 'bg-gray-100 text-gray-400' }}">DB ({{ $log->metadata['db_table'] ?? '-' }})</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 status-cell">
                                <span class="status-badge px-3 py-1 rounded-full text-xs font-medium">
                                    {{ strtoupper($log->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 time-cell">
                                {{ $log->updated_at->diffForHumans() }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="flex flex-wrap gap-2">
                                    <button onclick="viewData({{ $log->id }})" class="text-indigo-600 hover:underline">View</button>
                                    @if(!$hasDb && $log->status === 'completed')
                                        <form action="{{ route('pipeline.move', $log->id) }}" method="POST">@csrf<button class="text-orange-600 hover:underline">Move to DB</button></form>
                                    @endif
                                    @if($hasDb)
                                        <form action="{{ route('pipeline.export', $log->id) }}" method="POST">@csrf<button class="text-green-600 hover:underline">Export Back</button></form>
                                    @endif
                                    <form action="{{ route('pipeline.retry', $log->id) }}" method="POST">@csrf<button class="text-blue-600 hover:underline">Retry</button></form>
                                    <form action="{{ route('pipeline.destroy', $log->id) }}" method="POST" onsubmit="return confirm('Delete this log and ALL processed files (Staging, Parquet, DB Table)?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                No files processed yet. Try uploading one!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Data Modal -->
        <div id="dataModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[80vh] overflow-hidden flex flex-col">
                <div class="p-6 border-b flex justify-between items-center">
                    <h2 id="modalTitle" class="text-xl font-bold">File Content</h2>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6 overflow-auto bg-gray-50 flex-grow">
                    <div id="modalTableContainer" class="bg-white border rounded overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead id="modalTableHeader" class="bg-gray-100 border-b"></thead>
                            <tbody id="modalTableBody" class="divide-y"></tbody>
                        </table>
                    </div>
                    <pre id="modalContent" class="hidden text-xs font-mono p-4 bg-white border rounded"></pre>
                </div>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-gray-800 mb-2">📄 Example Files</h3>
                <p class="text-sm text-gray-600 mb-2">Ready to test files in:</p>
                <code class="block bg-gray-50 p-2 text-xs rounded truncate">storage/app/examples</code>
                <ul class="mt-2 text-xs text-blue-600 list-disc list-inside">
                    <li>01_sales_normal.csv</li>
                    <li>02_users_data.json</li>
                    <li>03_transactions_no_date.csv</li>
                    <li>04_inventory_simple.json</li>
                    <li>05_unsupported_format.txt</li>
                </ul>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-gray-800 mb-2">📂 Raw Layer (NAS)</h3>
                <p class="text-sm text-gray-600">Simulated folder where raw files are dropped.</p>
                <code class="block mt-2 bg-gray-50 p-2 text-xs rounded">storage/app/raw</code>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-gray-800 mb-2">🛠️ Staging Layer</h3>
                <p class="text-sm text-gray-600">Cleaned & Normalized JSON data for debugging.</p>
                <code class="block mt-2 bg-gray-50 p-2 text-xs rounded">storage/app/staging</code>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-gray-800 mb-2">💎 Parquet Layer</h3>
                <p class="text-sm text-gray-600">Final partitioned storage for Big Data Analytics.</p>
                <code class="block mt-2 bg-gray-50 p-2 text-xs rounded">storage/app/parquet</code>
            </div>
        </div>
    </div>

    <script>
        const statusClasses = {
            'pending': 'bg-gray-100 text-gray-800',
            'processing': 'bg-blue-100 text-blue-800 animate-pulse',
            'completed': 'bg-green-100 text-green-800',
            'failed': 'bg-red-100 text-red-800',
        };

        let isUpdating = false;

        function updateLogs() {
            if (isUpdating) return;
            isUpdating = true;
            
            const icon = document.getElementById('refresh-icon');
            icon.classList.add('animate-spin');

            fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(logs => {
                const tbody = document.getElementById('log-table-body');
                
                if (logs.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-12 text-center text-gray-500">No files processed yet. Try uploading one!</td></tr>';
                    return;
                }

                if (tbody.querySelector('td[colspan]')) {
                    tbody.innerHTML = '';
                }

                let hasActiveJobs = false;

                logs.forEach(log => {
                    if (log.status === 'pending' || log.status === 'processing') {
                        hasActiveJobs = true;
                    }

                    let row = document.getElementById(`log-${log.id}`);
                    if (!row) {
                        row = document.createElement('tr');
                        row.id = `log-${log.id}`;
                        row.className = 'hover:bg-gray-50 transition';
                        tbody.prepend(row);
                    }
                    
                    row.innerHTML = `
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">${log.file_name}</div>
                            <div class="text-[10px] text-gray-400 font-mono mt-1">${fileName}</div>
                            <div class="mt-1 text-xs text-gray-500"><span class="font-semibold">${log.file_type}</span> • ${log.row_count} rows</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold ${log.original_path ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-gray-100 text-gray-400'}">NAS</span>
                                <span class="text-gray-300">→</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold ${hasParquet ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-gray-100 text-gray-400'}">PARQUET</span>
                                <span class="text-gray-300">→</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold ${hasDb ? 'bg-orange-100 text-orange-700 border border-orange-200' : 'bg-gray-100 text-gray-400'}">DB (${hasDb ? log.metadata.db_table : '-'})</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 status-cell">
                            <span class="status-badge px-3 py-1 rounded-full text-xs font-medium ${statusClasses[log.status] || 'bg-gray-100'}">
                                ${log.status.toUpperCase()}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500 time-cell">
                            ${moment(log.updated_at).fromNow()}
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div class="flex flex-wrap gap-2">
                                <button onclick="viewData(${log.id})" class="text-indigo-600 hover:underline">View</button>
                                ${(!hasDb && log.status === 'completed') ? `
                                    <form action="/pipeline/move/${log.id}" method="POST">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <button class="text-orange-600 hover:underline">Move to DB</button>
                                    </form>
                                ` : ''}
                                ${hasDb ? `
                                    <form action="/pipeline/export/${log.id}" method="POST">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <button class="text-green-600 hover:underline">Export Back</button>
                                    </form>
                                ` : ''}
                                <form action="/pipeline/retry/${log.id}" method="POST">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                    <button class="text-blue-600 hover:underline">Retry</button>
                                </form>
                                <form action="/pipeline/delete/${log.id}" method="POST" onsubmit="return confirm('Delete this log and ALL processed files?')">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    `;
                });

                // SMART POLLING: Only schedule next update if there are active jobs
                if (hasActiveJobs) {
                    setTimeout(updateLogs, 3000);
                }
            })
            .finally(() => {
                isUpdating = false;
                icon.classList.remove('animate-spin');
            });
        }

        // Initial call
        updateLogs();

        function viewData(id) {
            fetch(`/pipeline/data/${id}`)
                .then(res => res.json())
                .then(res => {
                    if (res.error) return alert(res.error);
                    document.getElementById('modalTitle').innerText = `Content of ${res.file_name}`;
                    
                    const data = res.data;
                    const header = document.getElementById('modalTableHeader');
                    const body = document.getElementById('modalTableBody');
                    
                    header.innerHTML = '';
                    body.innerHTML = '';

                    if (data && data.length > 0) {
                        // Create Header
                        const columns = Object.keys(data[0]);
                        const headerRow = document.createElement('tr');
                        columns.forEach(col => {
                            const th = document.createElement('th');
                            th.className = 'px-4 py-2 font-bold uppercase text-gray-600 border-r last:border-0';
                            th.innerText = col;
                            headerRow.appendChild(th);
                        });
                        header.appendChild(headerRow);

                        // Create Body
                        data.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.className = 'hover:bg-gray-50';
                            columns.forEach(col => {
                                const td = document.createElement('td');
                                td.className = 'px-4 py-2 border-r last:border-0 text-gray-700';
                                td.innerText = row[col] !== null ? row[col] : '-';
                                tr.appendChild(td);
                            });
                            body.appendChild(tr);
                        });
                    }

                    document.getElementById('dataModal').classList.remove('hidden');
                });
        }

        function closeModal() {
            document.getElementById('dataModal').classList.add('hidden');
        }
    </script>
</body>
</html>
