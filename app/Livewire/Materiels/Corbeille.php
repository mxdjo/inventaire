<?php

namespace App\Livewire\Materiels;

use App\Actions\Materiels;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Materiel;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Corbeille')]
class Corbeille extends Component
{
    use AvecMessages, WithPagination;

    public function mount(): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
    }

    public function restaurer(Materiels $materiels, int $id): void
    {
        $this->tenter(fn () => $materiels->restaurer(Auth::user(), Materiel::onlyTrashed()->findOrFail($id)), 'Article restauré.');
    }

    public function render()
    {
        return view('livewire.materiels.corbeille', [
            'materiels' => Materiel::onlyTrashed()->with(['centre', 'responsable'])->orderByDesc('deleted_at')->paginate(25),
        ]);
    }
}
