<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Código de convite de um autorizador. Quem informa o código no portal
 * entra aprovado em nome do autorizador, até a validade do código (se houver).
 * Passada a validade ou excluído o código, todos que entraram por ele são bloqueados.
 */
class Convite extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected function casts(): array
    {
        return [
            'valido_ate' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function solicitacoes()
    {
        return $this->hasMany(Solicitacao::class);
    }

    /**
     * Códigos sem diferenciar maiúsculas: guardados e comparados em maiúsculas
     */
    public static function normalizaCodigo($codigo)
    {
        return strtoupper(trim((string) $codigo));
    }

    protected function codigo(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => self::normalizaCodigo($value)
        );
    }

    /**
     * Convite existente, não excluído e dentro da validade
     */
    public static function valido($codigo)
    {
        return self::where('codigo', self::normalizaCodigo($codigo))
            ->where(fn ($q) => $q->whereNull('valido_ate')->orWhere('valido_ate', '>', now()))
            ->first();
    }

    public function expirado()
    {
        return $this->valido_ate && $this->valido_ate->isPast();
    }

    /**
     * Bloqueia (tira da radcheck) todos que entraram pelo código e ainda estão aprovados
     */
    public function bloquearConvidados($motivo)
    {
        foreach ($this->solicitacoes()->currentStatus('aprovado')->with('visitante')->get() as $solicitacao) {
            $solicitacao->setStatus('bloqueado', $motivo);
        }
    }
}
