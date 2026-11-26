<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\TicketCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class TicketCategoryController extends Controller
{
    public function store(Request $request, Event $event)
    {
        $event->categories()->create($this->validated($request, $event->getKey()));

        return redirect()->route('admin.events.edit', $event)->with('success', 'Kategori tiket ditambahkan.');
    }

    public function update(Request $request, TicketCategory $category)
    {
        $data = $this->validated($request, $category->event_id, $category);

        // Bersyarat & atomik: kuota tidak boleh di bawah jumlah yang sudah dipesan.
        $updated = TicketCategory::query()
            ->whereKey($category->getKey())
            ->where('booked', '<=', $data['quota'])
            ->update($data);

        // MySQL melaporkan 0 baris jika nilainya tidak berubah, jadi pastikan penyebabnya.
        $booked = $category->fresh()->booked;

        if ($updated === 0 && $booked > $data['quota']) {
            return back()->with('error', "Kuota tidak boleh kurang dari jumlah yang sudah dipesan ({$booked}).");
        }

        return back()->with('success', 'Kategori tiket diperbarui.');
    }

    public function destroy(TicketCategory $category)
    {
        if ($category->orderItems()->exists()) {
            return back()->with('error', 'Kategori yang sudah pernah dipesan tidak bisa dihapus.');
        }

        $category->delete();

        return back()->with('success', 'Kategori tiket dihapus.');
    }

    private function validated(Request $request, int $eventId, ?TicketCategory $category = null): array
    {
        $endRules = ['nullable', 'date'];

        if ($request->filled('sales_start_at')) {
            $endRules[] = 'after:sales_start_at';
        }

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('ticket_categories', 'name')->where('event_id', $eventId)->ignore($category?->getKey()),
            ],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'quota' => ['required', 'integer', 'min:0', 'max:1000000'],
            'sales_start_at' => ['nullable', 'date'],
            'sales_end_at' => $endRules,
        ]);

        foreach (['sales_start_at', 'sales_end_at'] as $field) {
            $data[$field] = empty($data[$field]) ? null : Carbon::parse($data[$field]);
        }

        return $data;
    }
}
