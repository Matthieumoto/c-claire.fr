<?php
use App\Admin\Admin;

/** Éditeur générique d'une section de contenu (voir App\Admin\Schema). */
$input = function (string $name, string $id, string $type, mixed $value): string {
    $v = e(is_scalar($value) ? (string) $value : '');
    return match ($type) {
        'textarea' => '<textarea id="' . $id . '" name="' . $name . '" rows="' . max(3, min(12, (int) ceil(mb_strlen((string) $value) / 80) + 1)) . '">' . $v . '</textarea>',
        'checkbox' => '<input id="' . $id . '" name="' . $name . '" type="checkbox" value="1"' . ($value ? ' checked' : '') . '>',
        'readonly' => '<p class="a-readonly" id="' . $id . '">' . $v . '</p>',
        default => '<input id="' . $id . '" name="' . $name . '" type="' . ($type === 'tel' ? 'tel' : ($type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text'))) . '" value="' . $v . '">',
    };
};
?>
<div class="a-split">
  <nav class="a-side" aria-label="Sections">
    <?php foreach ($sections as $k => $s): ?><a href="/admin/contenu/<?= e($k) ?>"<?= $k === $key ? ' aria-current="page"' : '' ?>><?= e($s['titre']) ?></a><?php endforeach; ?>
  </nav>
  <section>
    <h1><?= e($section['titre']) ?></h1>
    <?php if (!empty($section['intro'])): ?><p class="a-intro"><?= e($section['intro']) ?></p><?php endif; ?>
    <form method="post" action="/admin/contenu/<?= e($key) ?>" class="a-form a-form--wide">
      <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
      <?php foreach ($section['fields'] as $fi => $field):
          [$k, $label, $type] = $field;
          $hint = is_string($field[3] ?? null) ? $field[3] : null;
          $postKey = $k === '' ? '_racine' : $k;
          $value = $k === '' ? $data : Admin::getPath($data, $k);
      ?>
        <?php if ($type === 'list'):
            $rows = is_array($value) ? array_values($value) : [];
            $fixed = ($field[4] ?? null) === 'fixed';
            if (!$fixed) { $rows[] = []; }
        ?>
        <fieldset class="a-list-field">
          <legend><?= e($label) ?></legend>
          <?php foreach ($rows as $i => $row): $isNew = !$fixed && $i === count($rows) - 1; ?>
          <div class="a-item<?= $isNew ? ' a-item--new' : '' ?>">
            <p class="a-item__head"><?= $isNew ? 'Ajouter un élément' : ($fixed ? e($row['nom'] ?? '') : 'Élément ' . ($i + 1)) ?></p>
            <?php foreach ($field[3] as [$sk, $slabel, $stype]):
                if ($fixed && $sk === 'nom') { continue; }
                $id = 'f-' . $fi . '-' . $i . '-' . $sk;
            ?>
            <div class="a-field<?= $stype === 'checkbox' ? ' a-field--check' : '' ?>">
              <?php if ($stype === 'checkbox'): ?>
                <?= $input('f[' . $postKey . '][' . $i . '][' . $sk . ']', $id, $stype, $row[$sk] ?? false) ?><label for="<?= $id ?>"><?= e($slabel) ?></label>
              <?php else: ?>
                <label for="<?= $id ?>"><?= e($slabel) ?></label>
                <?= $input('f[' . $postKey . '][' . $i . '][' . $sk . ']', $id, $stype, $row[$sk] ?? '') ?>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php if (!$fixed && !$isNew): ?>
            <div class="a-item__tools">
              <label>Position <input type="number" name="f[<?= $postKey ?>][<?= $i ?>][_ordre]" value="<?= $i + 1 ?>" min="1" max="99"></label>
              <label><input type="checkbox" name="f[<?= $postKey ?>][<?= $i ?>][_suppr]" value="1"> Supprimer</label>
            </div>
            <?php elseif ($isNew): ?>
            <input type="hidden" name="f[<?= $postKey ?>][<?= $i ?>][_ordre]" value="99">
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </fieldset>
        <?php else: $id = 'f-' . $fi; ?>
        <div class="a-field<?= $type === 'checkbox' ? ' a-field--check' : '' ?>">
          <label for="<?= $id ?>"><?= e($label) ?></label>
          <?= $input('f[' . $postKey . ']', $id, $type, $value ?? '') ?>
          <?php if ($hint): ?><p class="a-hint"><?= e($hint) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
      <?php endforeach; ?>
      <div class="a-actions"><button class="a-btn" type="submit">Enregistrer</button></div>
    </form>
  </section>
</div>
