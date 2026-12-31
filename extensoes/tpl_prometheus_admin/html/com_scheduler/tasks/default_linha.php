<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_scheduler
 *
 * @copyright   (C) 2021 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// Restrict direct access
defined('_JEXEC') or die;

// Parte do override de com_scheduler/tasks/default.php (Joomla 6.2.2), carregada por loadTemplate(): o laço das
// linhas da tabela. Mudam só as datas e o campo oculto da ordem, que aqui é type="hidden".
// As linhas longas são as do original, para o diff da conferência mostrar só as datas.
// phpcs:disable Generic.Files.LineLength

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Scheduler\Administrator\Scheduler\Scheduler;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;

/** @var  \Joomla\Component\Scheduler\Administrator\View\Tasks\HtmlView  $this*/

$user      = Factory::getApplication()->getIdentity();
$userId    = $user->id;
$saveOrder = $this->state->get('list.ordering') == 'a.ordering';

?>
                <?php foreach ($this->items as $i => $item) :
                    $canCreate  = $user->authorise('core.create', 'com_scheduler');
                    $canEdit    = $user->authorise('core.edit', 'com_scheduler');
                    $canCheckin = $user->authorise('core.manage', 'com_checkin') || $item->checked_out == $userId || is_null($item->checked_out);
                    $canChange  = $user->authorise('core.edit.state', 'com_scheduler') && $canCheckin;
                    ?>

                    <!-- Row begins -->
                    <tr class="row<?php echo $i % 2; ?>"
                        data-draggable-group="none"
                    >
                        <!-- Item Checkbox -->
                        <td class="text-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->title); ?>
                        </td>

                        <!-- Draggable handle -->
                        <td class="text-center d-none d-md-table-cell">
                            <?php
                            $iconClass = '';
                            if (!$canChange) {
                                $iconClass = ' inactive';
                            } elseif (!$saveOrder) {
                                $iconClass = ' inactive" title="' . Text::_('JORDERINGDISABLED');
                            }
                            ?>

                            <span class="sortable-handler <?php echo $iconClass ?>">
                                    <span class="icon-ellipsis-v" aria-hidden="true"></span>
                            </span>

                            <?php if ($canChange && $saveOrder) : ?>
                                <input type="hidden" class="hidden text-area-order" name="order[]" size="5"
                                       value="<?php echo $item->ordering; ?>"
                                >
                            <?php endif; ?>
                        </td>

                        <!-- Item State -->
                        <td class="text-center">
                            <?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'tasks.', $canChange); ?>
                        </td>

                        <!-- Item name, edit link, and note (@todo: should it be moved?) -->
                        <th scope="row">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'tasks.', $canCheckin); ?>
                            <?php endif; ?>
                            <?php if ($item->locked) : ?>
                                <?php echo HTMLHelper::_('jgrid.action', $i, 'unlock', ['enabled' => $canChange, 'prefix' => 'tasks.',
                                    'active_class' => 'none fa fa-running border-dark text-body',
                                    'inactive_class' => 'none fa fa-running', 'tip' => true, 'translate' => false,
                                    'active_title' => Text::sprintf('COM_SCHEDULER_RUNNING_SINCE', DataNaTela::comHora($item->locked)),
                                    'inactive_title' => Text::sprintf('COM_SCHEDULER_RUNNING_SINCE', DataNaTela::comHora($item->locked)),
                                    ]); ?>
                            <?php endif; ?>
                            <span class="task-title">
                                <?php if ($canEdit) : ?>
                                    <a href="<?php echo Route::_('index.php?option=com_scheduler&task=task.edit&id=' . $item->id); ?>"
                                        title="<?php echo Text::_('JACTION_EDIT'); ?> <?php echo $this->escape($item->title); ?>"> <?php echo $this->escape($item->title); ?>
                                    </a>
                                <?php else : ?>
                                     <?php echo $this->escape($item->title); ?>
                                <?php endif; ?>
                                <?php if (!in_array($item->last_exit_code, [Status::OK, Status::WILL_RESUME])) : ?>
                                    <span class="failure-indicator icon-exclamation-triangle" aria-hidden="true"></span>
                                    <div role="tooltip">
                                        <?php echo Text::sprintf("COM_SCHEDULER_MANAGER_TOOLTIP_TASK_FAILING", $item->last_exit_code); ?>
                                    </div>
                                <?php endif; ?>
                            </span>

                            <?php if ($item->note) : ?>
                                <span class="small">
                                    <?php echo Text::sprintf('JGLOBAL_LIST_NOTE', $this->escape($item->note)); ?>
                                </span>
                            <?php endif; ?>
                        </th>

                        <!-- Item type -->
                        <td class="small d-none d-md-table-cell">
                            <?php echo $this->escape($item->safeTypeTitle); ?>
                        </td>

                        <!-- Last run date -->
                        <td class="small d-none d-lg-table-cell">
                            <?php echo $item->last_execution ? DataNaTela::comHora($item->last_execution) : '-'; ?>
                        </td>

                        <!-- Next run date -->
                        <td class="small d-none d-lg-table-cell">
                            <?php echo $item->next_execution ? DataNaTela::comHora($item->next_execution) : Text::_('COM_SCHEDULER_NEXT_RUN_MANUAL'); ?>
                        </td>

                        <!-- Test task -->
                        <td class="small d-none d-md-table-cell">
                            <div id="run-task-btn-wrapper"
                                    <?php
                                    $disabled = ($item->state < 0 || !Scheduler::isAuthorizedToRun($item, $user));
                                    if ($disabled) :
                                        $reason = Text::_($item->state < 0 ? "COM_SCHEDULER_MANAGER_TOOLTIP_TASK_TRASHED" : "COM_SCHEDULER_MANAGER_TOOLTIP_NOT_AUTHORIZED");
                                        echo ' data-toggle="tooltip" data-placement="top" title="' . $reason . '"';
                                    endif;
                                    ?>
                                >
                                <button type="button" class="btn btn-sm btn-warning" <?php echo $disabled ? 'disabled' : ''; ?>
                                        data-scheduler-run
                                        data-id="<?php echo (int) $item->id; ?>" data-title="<?php echo htmlspecialchars($item->title); ?>"
                                        data-url="<?php echo Route::_('index.php?option=com_ajax&format=json&plugin=RunSchedulerTest&group=system&id=' . (int) $item->id); ?>">
                                    <span class="fa fa-play fa-sm me-2"></span>
                                    <?php echo Text::_('COM_SCHEDULER_TEST_RUN'); ?>
                                </button>
                            </div>
                        </td>

                        <!-- Priority -->
                        <td class="small d-none d-lg-table-cell">
                            <?php if ($item->priority === -1) : ?>
                                <span class="badge bg-info"><?php echo Text::_('COM_SCHEDULER_LABEL_TASK_PRIORITY_LOW'); ?></span>
                            <?php elseif ($item->priority === 0) : ?>
                                <span class="badge bg-success"><?php echo Text::_('COM_SCHEDULER_LABEL_TASK_PRIORITY_NORMAL'); ?></span>
                            <?php elseif ($item->priority === 1) : ?>
                                <span class="badge bg-danger"><?php echo Text::_('COM_SCHEDULER_LABEL_TASK_PRIORITY_HIGH'); ?></span>
                            <?php endif; ?>
                        </td>

                        <!-- Item ID -->
                        <td class="d-none d-md-table-cell">
                            <?php echo (int) $item->id; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
