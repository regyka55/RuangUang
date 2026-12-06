<?php

namespace App\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FinanceApiController extends Controller
{
    public function health(): JsonResponse
    {
        DB::connection('finance')->select('SELECT 1');

        return response()->json(['data' => ['status' => 'ok']]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $month = $this->validatedMonth($request->query('month'));
        $monthStart = $month . '-01';
        $monthDate = new DateTimeImmutable($monthStart);
        $monthEnd = $monthDate->modify('+1 month')->format('Y-m-d');
        $trendStart = $monthDate->modify('-5 months')->format('Y-m-d');
        $database = DB::connection('finance');
        $userId = auth()->id();

        $summary = $database->table('transactions')
            ->where('user_id', $userId)
            ->where('transaction_date', '>=', $monthStart)
            ->where('transaction_date', '<', $monthEnd)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) AS balance,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
            ")
            ->first();

        $balance = $database->table('transactions')
            ->where('user_id', $userId)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) AS balance")
            ->value('balance');
        $savings = $database->table('savings')
            ->where('user_id', $userId)
            ->selectRaw('COALESCE(SUM(target_amount), 0) AS target, COALESCE(SUM(saved_amount), 0) AS saved')
            ->first();

        $trendRows = $database->table('transactions')
            ->where('user_id', $userId)
            ->where('transaction_date', '>=', $trendStart)
            ->where('transaction_date', '<', $monthEnd)
            ->selectRaw("
                DATE_FORMAT(transaction_date, '%Y-%m') AS month,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
            ")
            ->groupByRaw("DATE_FORMAT(transaction_date, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $trend = [];
        for ($offset = 5; $offset >= 0; $offset--) {
            $date = $monthDate->modify('-' . $offset . ' months');
            $key = $date->format('Y-m');
            $row = $trendRows->get($key);
            $trend[] = [
                'month' => $key,
                'income' => $row ? 0 + $row->income : 0,
                'expense' => $row ? 0 + $row->expense : 0,
            ];
        }

        $expensesByCategory = $database->table('transactions as t')
            ->join('categories as c', function ($join) {
                $join->on('c.id', '=', 't.category_id')
                    ->on('c.user_id', '=', 't.user_id');
            })
            ->where('t.user_id', $userId)
            ->where('t.type', 'expense')
            ->where('t.transaction_date', '>=', $monthStart)
            ->where('t.transaction_date', '<', $monthEnd)
            ->select('c.id', 'c.name', 'c.color', 'c.budget_amount as budgetAmount')
            ->selectRaw('COALESCE(SUM(t.amount), 0) AS amount')
            ->groupBy('c.id', 'c.name', 'c.color', 'c.budget_amount')
            ->orderByDesc('amount')
            ->get()
            ->map(function ($category) {
                $category->amount = 0 + $category->amount;
                $category->budgetAmount = $category->budgetAmount === null ? null : 0 + $category->budgetAmount;

                return $category;
            });

        return response()->json([
            'data' => [
                'month' => $month,
                'summary' => [
                    'balance' => 0 + $balance,
                    'income' => 0 + $summary->income,
                    'expense' => 0 + $summary->expense,
                    'savingsTarget' => 0 + $savings->target,
                    'savingsSaved' => 0 + $savings->saved,
                ],
                'trend' => $trend,
                'expensesByCategory' => $expensesByCategory,
            ],
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $database = DB::connection('finance');
        $query = $database->table('transactions as t')
            ->leftJoin('categories as c', function ($join) {
                $join->on('c.id', '=', 't.category_id')
                    ->on('c.user_id', '=', 't.user_id');
            })
            ->select(
                't.id',
                't.category_id as categoryId',
                't.type',
                't.description',
                't.amount',
                't.transaction_date as date',
                'c.name as categoryName',
                'c.color as categoryColor'
            )
            ->where('t.user_id', auth()->id());

        if ($request->query->has('month') && $request->query('month') !== '') {
            $monthStart = $this->validatedMonth($request->query('month')) . '-01';
            $monthEnd = (new DateTimeImmutable($monthStart))->modify('+1 month')->format('Y-m-d');
            $query->where('t.transaction_date', '>=', $monthStart)
                ->where('t.transaction_date', '<', $monthEnd);
        }

        $type = $request->query('type');
        if ($type !== null && $type !== '') {
            if (!in_array($type, ['income', 'expense'], true)) {
                throw ValidationException::withMessages(['type' => 'Jenis transaksi tidak valid.']);
            }
            $query->where('t.type', $type);
        }

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $search = '%' . trim($search) . '%';
            $query->where(function ($builder) use ($search) {
                $builder->where('t.description', 'like', $search)
                    ->orWhere('c.name', 'like', $search);
            });
        }

        if ($request->query->has('limit')) {
            $limit = filter_var($request->query('limit'), FILTER_VALIDATE_INT);
            if ($limit === false || $limit < 1 || $limit > 100) {
                throw ValidationException::withMessages(['limit' => 'Limit harus berupa angka antara 1 dan 100.']);
            }
            $query->limit($limit);
        }

        return response()->json([
            'data' => $query->orderByDesc('t.transaction_date')->orderByDesc('t.id')->get(),
        ]);
    }

    public function showTransaction(string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $transaction = DB::connection('finance')->table('transactions as t')
            ->leftJoin('categories as c', function ($join) {
                $join->on('c.id', '=', 't.category_id')
                    ->on('c.user_id', '=', 't.user_id');
            })
            ->where('t.id', $id)
            ->select(
                't.id',
                't.category_id as categoryId',
                't.type',
                't.description',
                't.amount',
                't.transaction_date as date',
                'c.name as categoryName',
                'c.color as categoryColor'
            )
            ->where('t.user_id', auth()->id())
            ->first();

        if (!$transaction) {
            return $this->error('Transaksi tidak ditemukan.', 404);
        }

        return response()->json(['data' => $transaction]);
    }

    public function storeTransaction(Request $request): JsonResponse
    {
        $data = $this->validatedTransaction($request);
        $categoryId = $this->validateCategoryForType($data['categoryId'] ?? null, $data['type']);
        $now = now();
        $id = DB::connection('finance')->table('transactions')->insertGetId([
            'category_id' => $categoryId,
            'user_id' => auth()->id(),
            'type' => $data['type'],
            'description' => trim($data['description']),
            'amount' => $data['amount'],
            'transaction_date' => $data['date'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'data' => $this->requireRow('transactions', $id, 'Transaksi'),
        ], 201);
    }

    public function updateTransaction(Request $request, string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $this->requireRow('transactions', $id, 'Transaksi');

        $data = $this->validatedTransaction($request);
        $categoryId = $this->validateCategoryForType($data['categoryId'] ?? null, $data['type']);
        DB::connection('finance')->table('transactions')
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->update([
                'category_id' => $categoryId,
                'type' => $data['type'],
                'description' => trim($data['description']),
                'amount' => $data['amount'],
                'transaction_date' => $data['date'],
                'updated_at' => now(),
            ]);

        return response()->json([
            'data' => $this->requireRow('transactions', $id, 'Transaksi'),
        ]);
    }

    public function deleteTransaction(string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $this->requireRow('transactions', $id, 'Transaksi');
        DB::connection('finance')->table('transactions')
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->delete();

        return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
    }

    public function categories(Request $request): JsonResponse
    {
        $month = $this->validatedMonth($request->query('month'));
        $monthStart = $month . '-01';
        $monthEnd = (new DateTimeImmutable($monthStart))->modify('+1 month')->format('Y-m-d');
        $categories = DB::connection('finance')->table('categories as c')
            ->leftJoin('transactions as t', function ($join) {
                $join->on('t.category_id', '=', 'c.id')
                    ->on('t.user_id', '=', 'c.user_id');
            })
            ->where('c.user_id', auth()->id())
            ->select('c.id', 'c.name', 'c.type', 'c.color', 'c.budget_amount as budgetAmount')
            ->selectRaw('COUNT(t.id) AS transactionCount')
            ->selectRaw("
                COALESCE(SUM(CASE
                    WHEN t.type = 'expense'
                    AND t.transaction_date >= ?
                    AND t.transaction_date < ?
                    THEN t.amount ELSE 0 END), 0) AS monthSpent
            ", [$monthStart, $monthEnd])
            ->groupBy('c.id', 'c.name', 'c.type', 'c.color', 'c.budget_amount')
            ->orderBy('c.type')
            ->orderBy('c.name')
            ->get()
            ->map(function ($category) {
                $category->budgetAmount = $category->budgetAmount === null ? null : 0 + $category->budgetAmount;
                $category->transactionCount = (int) $category->transactionCount;
                $category->monthSpent = 0 + $category->monthSpent;

                return $category;
            });

        return response()->json(['data' => $categories]);
    }

    public function showCategory(string $id): JsonResponse
    {
        $category = $this->requireRow('categories', $this->validatedId($id), 'Kategori');

        return response()->json(['data' => $category]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $this->validatedCategory($request);
        if ($this->categoryNameExists($data['name'], $data['type'])) {
            return $this->error('Nama kategori dengan jenis tersebut sudah digunakan.', 409);
        }

        $now = now();
        $id = DB::connection('finance')->table('categories')->insertGetId([
            'user_id' => auth()->id(),
            'name' => trim($data['name']),
            'type' => $data['type'],
            'color' => $data['color'] ?? '#6366f1',
            'budget_amount' => $data['budgetAmount'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'data' => $this->requireRow('categories', $id, 'Kategori'),
        ], 201);
    }

    public function updateCategory(Request $request, string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $this->requireRow('categories', $id, 'Kategori');
        $data = $this->validatedCategory($request);
        if ($this->categoryNameExists($data['name'], $data['type'], $id)) {
            return $this->error('Nama kategori dengan jenis tersebut sudah digunakan.', 409);
        }

        if ($data['type'] !== 'both') {
            $conflictingType = $data['type'] === 'income' ? 'expense' : 'income';
            $hasConflictingTransactions = DB::connection('finance')->table('transactions')
                ->where('category_id', $id)
                ->where('user_id', auth()->id())
                ->where('type', $conflictingType)
                ->exists();
            if ($hasConflictingTransactions) {
                return $this->error(
                    'Jenis kategori tidak dapat diubah karena masih dipakai transaksi dengan jenis lain.',
                    409
                );
            }
        }

        DB::connection('finance')->table('categories')
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->update([
                'name' => trim($data['name']),
                'type' => $data['type'],
                'color' => $data['color'] ?? '#6366f1',
                'budget_amount' => $data['budgetAmount'] ?? null,
                'updated_at' => now(),
            ]);

        return response()->json([
            'data' => $this->requireRow('categories', $id, 'Kategori'),
        ]);
    }

    public function deleteCategory(string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $this->requireRow('categories', $id, 'Kategori');
        if (DB::connection('finance')->table('transactions')
            ->where('category_id', $id)
            ->where('user_id', auth()->id())
            ->exists()) {
            return $this->error('Kategori masih dipakai transaksi. Ubah atau hapus transaksinya lebih dahulu.', 409);
        }

        DB::connection('finance')->table('categories')
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->delete();

        return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
    }

    public function savings(): JsonResponse
    {
        $savings = DB::connection('finance')->table('savings')
            ->where('user_id', auth()->id())
            ->select(
                'id',
                'name',
                'target_amount as targetAmount',
                'saved_amount as savedAmount',
                'target_date as targetDate',
                'color'
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $savings]);
    }

    public function showSaving(string $id): JsonResponse
    {
        $saving = $this->requireRow('savings', $this->validatedId($id), 'Target tabungan');

        return response()->json(['data' => $saving]);
    }

    public function storeSaving(Request $request): JsonResponse
    {
        $data = $this->validatedSaving($request);
        $now = now();
        $id = DB::connection('finance')->table('savings')->insertGetId([
            'user_id' => auth()->id(),
            'name' => trim($data['name']),
            'target_amount' => $data['targetAmount'],
            'saved_amount' => $data['savedAmount'] ?? 0,
            'target_date' => $data['targetDate'] ?? null,
            'color' => $data['color'] ?? '#6366f1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'data' => $this->requireRow('savings', $id, 'Target tabungan'),
        ], 201);
    }

    public function updateSaving(Request $request, string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $this->requireRow('savings', $id, 'Target tabungan');
        $data = $this->validatedSaving($request);
        DB::connection('finance')->table('savings')
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->update([
                'name' => trim($data['name']),
                'target_amount' => $data['targetAmount'],
                'saved_amount' => $data['savedAmount'] ?? 0,
                'target_date' => $data['targetDate'] ?? null,
                'color' => $data['color'] ?? '#6366f1',
                'updated_at' => now(),
            ]);

        return response()->json([
            'data' => $this->requireRow('savings', $id, 'Target tabungan'),
        ]);
    }

    public function deleteSaving(string $id): JsonResponse
    {
        $id = $this->validatedId($id);
        $this->requireRow('savings', $id, 'Target tabungan');
        DB::connection('finance')->table('savings')
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->delete();

        return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
    }

    private function validatedTransaction(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:income,expense',
            'categoryId' => 'nullable|integer|min:1',
            'description' => 'required|string|max:180',
            'amount' => 'required|numeric|gt:0|max:9999999999999',
            'date' => 'required|date_format:Y-m-d',
        ]);
    }

    private function validatedCategory(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:80',
            'type' => 'required|in:income,expense,both',
            'color' => ['sometimes', 'required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'budgetAmount' => 'nullable|numeric|min:0|max:9999999999999',
        ]);
    }

    private function validatedSaving(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'targetAmount' => 'required|numeric|gt:0|max:9999999999999',
            'savedAmount' => 'nullable|numeric|min:0|max:9999999999999',
            'targetDate' => 'nullable|date_format:Y-m-d',
            'color' => ['sometimes', 'required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
    }

    private function validateCategoryForType($categoryId, string $type): ?int
    {
        if ($categoryId === null || $categoryId === '') {
            return null;
        }

        $categoryType = DB::connection('finance')->table('categories')
            ->where('id', $categoryId)
            ->where('user_id', auth()->id())
            ->value('type');
        if ($categoryType === null) {
            throw new HttpException(400, 'Kategori tidak ditemukan.');
        }
        if ($categoryType !== 'both' && $categoryType !== $type) {
            throw new HttpException(400, 'Jenis kategori harus sesuai dengan jenis transaksi.');
        }

        return (int) $categoryId;
    }

    private function categoryNameExists(string $name, string $type, ?int $exceptId = null): bool
    {
        $query = DB::connection('finance')->table('categories')
            ->where('user_id', auth()->id())
            ->where('name', trim($name))
            ->where('type', $type);
        if ($exceptId !== null) {
            $query->where('id', '<>', $exceptId);
        }

        return $query->exists();
    }

    private function validatedMonth($month): string
    {
        if ($month === null || $month === '') {
            return now()->format('Y-m');
        }

        if (!is_string($month) || !preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month, $matches)
            || !checkdate((int) $matches[2], 1, (int) $matches[1])) {
            throw ValidationException::withMessages([
                'month' => 'Bulan harus menggunakan format YYYY-MM.',
            ]);
        }

        return $month;
    }

    private function validatedId(string $id): int
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            throw ValidationException::withMessages(['id' => 'ID tidak valid.']);
        }

        return (int) $id;
    }

    private function requireRow(string $table, int $id, string $label)
    {
        $row = DB::connection('finance')->table($table)
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->first();
        if (!$row) {
            throw new HttpException(404, $label . ' tidak ditemukan.');
        }

        return $row;
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['error' => $message], $status);
    }
}
