<select class="form-control" name="subcat" id="subcat" required>
    <option value="0" {{ (string)($selected ?? '0') === '0' ? 'selected' : '' }}>Categorie principală (fără părinte)</option>
    @php
        $renderCategoryOptions = function ($categories, $parentId = '0', $prefix = '', $selected = '0', array &$visited = []) use (&$renderCategoryOptions) {
            $items = $categories->filter(fn ($c) => (string)$c->subcat === (string)$parentId)->sortBy('name');
            foreach ($items as $cat) {
                if (isset($visited[$cat->id])) {
                    continue;
                }
                $visited[$cat->id] = true;
                $sel = ((string)$selected === (string)$cat->id) ? 'selected' : '';
                echo '<option value="' . e($cat->id) . '" ' . $sel . '>' . e($prefix . $cat->name) . '</option>';
                $renderCategoryOptions($categories, (string)$cat->id, $prefix . '— ', $selected, $visited);
            }
        };
        $visitedOpts = [];
        $renderCategoryOptions($categories, '0', '', (string)($selected ?? '0'), $visitedOpts);
    @endphp
</select>
