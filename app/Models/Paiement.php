<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    use HasFactory;

    protected $table = 'paiements';
    protected $fillable = ['demande_id', 'montant', 'statut', 'date_paiement', 'quittance', 'reference'];

    /** Statuts d'un paiement dont la quittance est déposée (Réglée) ou confirmée par la DAF (Payé). */
    public const STATUTS_REGLES = ['Réglée', 'Payé'];

    /** La quittance a déjà été déposée ou confirmée. */
    public function estRegle(): bool
    {
        return in_array($this->statut, self::STATUTS_REGLES, true);
    }

    public function demande()
    {
        return $this->belongsTo(Demande::class, 'demande_id');
    }
}
