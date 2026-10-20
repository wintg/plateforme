{{-- L'action principale (une seule par e-mail) : le bouton orange du kit, texte Cacao.
     Table plutôt que <a> stylé : Outlook ignore le padding sur les liens en ligne, pas sur les cellules. --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:24px"><tr>
    <td bgcolor="#E67A1E" style="background:#E67A1E;border-radius:999px"><a href="{{ $url }}" style="display:inline-block;padding:12px 28px;font-family:'Slabo 27px', Georgia, 'Times New Roman', serif;font-size:16px;line-height:20px;color:#3A1C0A;text-decoration:none">{{ $texte }}</a></td>
</tr></table>
