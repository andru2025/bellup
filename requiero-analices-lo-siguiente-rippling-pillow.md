# Plan: Categoría Favoritos primero + Excluir Adicionales del grid

## Contexto

El sistema de listado de productos en los carritos de cajero (`pos.php`, `order_edit.php`) y mesero (`order_modal.php`) necesita dos mejoras:

1. **Categoría "Favoritos" primera:** Los productos marcados en `product_favorites` deben aparecer agrupados en una categoría "Favoritos" que se renderiza antes de cualquier otra categoría. En la vista "Todos", los favoritos solo aparecen en esa sección (no se duplican en su categoría original).

2. **Excluir "Adicionales" del grid principal:** Los productos de la categoría "Adicionales" ya son tratados como extras (se cargan por separado para el modal de extras). No deben aparecer en el catálogo de productos.

## Estado actual

| Archivo | Favorites join | Excluye Adicionales |
|---------|---------------|---------------------|
| `actions/waiter/order_modal.php` | ✅ Sí (pero no como categoría separada) | ❌ No |
| `actions/cashier/pos.php` | ❌ No | ❌ No |
| `actions/cashier/order_edit.php` | ❌ No | ❌ No |

## Implementación

### Archivo 1: `actions/waiter/order_modal.php`

**Línea 43 — Añadir filtro Adicionales en el WHERE:**
```sql
WHERE p.is_available = 1 AND p.category != 'Adicionales'
```

**Líneas 47-51 — Reemplazar el loop de `$categories`:**
```php
$categories = [];
$favItems = array_values(array_filter($products, fn($p) => $p['is_favorite']));
if (!empty($favItems)) {
    $categories['Favoritos'] = $favItems;
}
foreach ($products as $p) {
    if ($p['is_favorite']) continue; // ya está en Favoritos
    $cat = $p['category'] ?: 'General';
    $categories[$cat][] = $p;
}
```

> Los tabs de categoría ya se generan con `foreach (array_keys($categories) as $cat)`, por lo que "Favoritos" aparecerá automáticamente como primer tab. El botón "⭐ Todos" ya existe y `filterCat('ALL')` mostrará todas las secciones incluyendo "Favoritos" primero.

---

### Archivo 2: `actions/cashier/pos.php`

**Línea 12 — Reemplazar query de productos:**
```sql
SELECT p.*, c.name as cat_name,
    CASE WHEN pf.product_id IS NOT NULL THEN 1 ELSE 0 END as is_favorite,
    COALESCE(pf.position, 999) as fav_pos
FROM products p
LEFT JOIN categories c ON p.category = c.name
LEFT JOIN product_favorites pf ON p.id = pf.product_id
WHERE p.is_available = 1 AND p.category != 'Adicionales'
ORDER BY is_favorite DESC, fav_pos ASC, p.category, p.name
```

**Líneas 13-17 — Reemplazar el loop de `$categories`:**
```php
$categories = [];
$favItems = array_values(array_filter($products, fn($p) => $p['is_favorite']));
if (!empty($favItems)) {
    $categories['Favoritos'] = $favItems;
}
foreach ($products as $p) {
    if ($p['is_favorite']) continue;
    $cat = $p['category'] ?: 'General';
    $categories[$cat][] = $p;
}
```

**Líneas 93-101 — Añadir badge ⭐ en los botones de producto** (similar al módulo mesero):
```php
<button onclick='addToCart(...)' ...>
    <?php if ($p['is_favorite']): ?><div class="text-[9px] text-amber-500 font-bold mb-0.5">⭐ Favorito</div><?php endif; ?>
    <div class="font-bold ...">nombre</div>
    <div class="font-mono ...">precio</div>
</button>
```

> `pos.php` no tiene tabs de categoría — muestra secciones verticales. "Favoritos" aparecerá como la primera sección. No hay que añadir tabs.

---

### Archivo 3: `actions/cashier/order_edit.php`

**Líneas 50-58 — Mismos cambios SQL + PHP que `pos.php`:**
- Añadir JOIN con `product_favorites`, agregar `is_favorite`/`fav_pos`, excluir Adicionales
- Reemplazar loop `$categories` para poner "Favoritos" primero (sin duplicados)
- Añadir badge ⭐ en los botones de producto (líneas ~117-130)

---

## Archivos a modificar

- `C:\wamp64\www\bell\actions\waiter\order_modal.php` (líneas 36-51)
- `C:\wamp64\www\bell\actions\cashier\pos.php` (líneas 12-17, 93-101)
- `C:\wamp64\www\bell\actions\cashier\order_edit.php` (líneas 50-58, ~117-130)

## Verificación

1. Abrir el POS de cajero → verificar que "Adicionales" no aparece en el grid de productos
2. Si hay productos en `product_favorites`, verificar que la sección "Favoritos" aparece primera
3. Verificar que los favoritos NO se repiten en su categoría original
4. Abrir el modal de mesero → misma verificación
5. Abrir "Modificar Orden" de cajero → misma verificación
6. Verificar que el modal de extras sigue funcionando (Adicionales aún se cargan por separado)
