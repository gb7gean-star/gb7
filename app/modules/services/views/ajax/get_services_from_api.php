<?php
  // Categorias distintas do fornecedor (para o filtro)
  $api_categories = array();
  if (!empty($services)) {
    foreach ($services as $row) {
      $cat = isset($row->category) ? trim(strip_tags($row->category)) : '';
      if ($cat !== '' && !in_array($cat, $api_categories)) $api_categories[] = $cat;
    }
    sort($api_categories);
  }
  // Texto do serviço pré-selecionado (edição)
  $selected_text = '';
  if (isset($api_service_id) && $api_service_id !== '' && !empty($services)) {
    foreach ($services as $row) {
      if ((string)$row->service === (string)$api_service_id) {
        $selected_text = strip_tags($row->service) . ' - ' . truncate_string(strip_tags($row->name), 60);
        break;
      }
    }
  }
?>
<label><?php echo lang('list_of_api_services'); ?></label>
<div class="api-service-picker">
  <input type="hidden" name="api_service_id" class="api-service-selected-id" value="<?php echo isset($api_service_id) ? strip_tags($api_service_id) : ''; ?>">
  <input type="text" class="form-control square api-service-search" placeholder="<?php echo lang('search_api_service'); ?>" value="<?php echo htmlspecialchars($selected_text, ENT_QUOTES); ?>" autocomplete="off">
  <?php if (!empty($api_categories)) { ?>
  <select class="form-control square api-service-category-filter">
    <option value=""><?php echo lang('all_categories'); ?></option>
    <?php foreach ($api_categories as $cat) { ?>
    <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES); ?>"><?php echo $cat; ?></option>
    <?php } ?>
  </select>
  <?php } ?>
  <div class="api-service-list">
    <?php
      if (!empty($services)) {
        foreach ($services as $key => $row) {
          $cat = isset($row->category) ? trim(strip_tags($row->category)) : '';
          $is_selected = (isset($api_service_id) && (string)$api_service_id === (string)$row->service);
    ?>
    <div class="api-service-row<?php echo $is_selected ? ' selected' : ''; ?>" data-service="<?php echo strip_tags($row->service); ?>" data-rate="<?php echo strip_tags($row->rate); ?>" data-min="<?php echo strip_tags($row->min); ?>" data-max="<?php echo strip_tags($row->max); ?>" data-name="<?php echo htmlspecialchars(strip_tags($row->name), ENT_QUOTES); ?>" data-type="<?php if(isset($row->type)) echo strtolower(strip_tags($row->type)); else echo 'default'; ?>" data-category="<?php echo htmlspecialchars($cat, ENT_QUOTES); ?>">
      <span class="api-service-id"><?php echo strip_tags($row->service); ?></span>
      <span class="api-service-name"><?php echo truncate_string(strip_tags($row->name), 60); ?></span>
      <?php if ($cat !== '') { ?><span class="api-service-category"><?php echo $cat; ?></span><?php } ?>
    </div>
    <?php }} ?>
    <div class="api-service-empty api-service-no-results d-none"><?php echo lang('no_api_services_found'); ?></div>
  </div>
  <?php if (empty($services)) { ?>
  <div class="api-service-empty"><?php echo lang('no_api_services_found'); ?></div>
  <?php } ?>
</div>
