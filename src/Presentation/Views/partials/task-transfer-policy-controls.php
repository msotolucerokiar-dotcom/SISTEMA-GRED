<fieldset class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-950">
  <legend class="px-1 font-semibold">Decisi&oacute;n para las tareas abiertas</legend>
  <div class="mb-3 flex flex-wrap items-end gap-2">
    <label class="font-semibold">Aplicar a todas
      <select data-task-policy-all class="mt-1 min-h-10 rounded-lg border border-amber-300 bg-white px-2">
        <option value="">Elige una pol&iacute;tica</option>
        <option value="keep_if_valid">Conservar supervisor vigente</option>
        <option value="transfer_supervisor">Transferir al nuevo responsable</option>
        <option value="cancel_with_reason">Cancelar con motivo individual</option>
      </select>
    </label>
    <button type="button" data-task-policy-apply class="min-h-10 rounded-lg border border-amber-400 bg-white px-3 font-semibold">Aplicar</button>
    <span class="text-slate-700">Puedes ajustar cada tarea por separado.</span>
  </div>
  <div class="space-y-3">
    <?php foreach ($openTasks as $policyTask): ?>
      <div class="grid gap-2 rounded-md border border-amber-100 bg-white p-2 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,.8fr)_minmax(12rem,1fr)] sm:items-end">
        <div><strong><?= $e($policyTask['intern_name'] ?? 'Tarea') ?></strong><small class="block text-slate-600">Supervisor actual: <?= $e($policyTask['responsible_name'] ?? 'No disponible') ?> · Tarea #<?= (int) $policyTask['id'] ?></small></div>
        <label class="font-semibold">Decisi&oacute;n
          <select name="task_policies[<?= (int) $policyTask['id'] ?>][policy]" data-task-policy class="mt-1 min-h-10 w-full rounded-lg border border-amber-300 bg-white px-2" required>
            <option value="">Selecciona</option>
            <option value="keep_if_valid">Conservar supervisor (si sigue autorizado)</option>
            <option value="transfer_supervisor">Transferir al nuevo responsable</option>
            <option value="cancel_with_reason">Cancelar esta tarea</option>
          </select>
        </label>
        <label class="font-semibold">Motivo si se cancela
          <input name="task_policies[<?= (int) $policyTask['id'] ?>][reason]" maxlength="500" placeholder="Explica por qu&eacute; se cancela" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-2">
        </label>
      </div>
    <?php endforeach; ?>
  </div>
</fieldset>
