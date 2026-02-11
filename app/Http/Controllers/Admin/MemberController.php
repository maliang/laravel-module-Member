<?php

namespace Modules\Member\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, Tag, Avatar, InputNumber};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Member\Models\Member;

class MemberController extends CrudController
{
    protected function getModelClass(): string
    {
        return Member::class;
    }

    protected function getResourceName(): string
    {
        return '会员';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%")
                    ->orWhere('nickname', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'username' => 'required|string|max:50|unique:members,username',
            'email' => 'nullable|email|unique:members,email',
            'phone' => 'nullable|string|max:20|unique:members,phone',
            'password' => 'required|string|min:6',
            'nickname' => 'nullable|string|max:50',
            'status' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'username' => "required|string|max:50|unique:members,username,{$id}",
            'email' => "nullable|email|unique:members,email,{$id}",
            'phone' => "nullable|string|max:20|unique:members,phone,{$id}",
            'password' => 'nullable|string|min:6',
            'nickname' => 'nullable|string|max:50',
            'status' => 'boolean',
        ];
    }

    protected function prepareStoreData(array $validated): array
    {
        $validated['password'] = bcrypt($validated['password']);
        return $validated;
    }

    protected function prepareUpdateData(array $validated): array
    {
        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['password'] = bcrypt($validated['password']);
        }
        return $validated;
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['用户名', 'username', Input::make()->props(['placeholder' => '请输入用户名'])],
                ['邮箱', 'email', Input::make()->props(['placeholder' => '请输入邮箱'])],
                ['手机', 'phone', Input::make()->props(['placeholder' => '请输入手机号'])],
                ['密码', 'password', Input::make()->props(['type' => 'password', 'placeholder' => '编辑时留空不修改'])],
                ['昵称', 'nickname', Input::make()->props(['placeholder' => '请输入昵称'])],
                ['状态', 'status', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('会员管理')
            ->apiPrefix('/api/admin/member/members')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'avatar', 'title' => '头像', 'width' => 80, 'slot' => [
                    Avatar::make()->props([
                        'src' => '{{ slotData.row.avatar }}',
                        'size' => 40,
                        'round' => true,
                    ]),
                ]],
                ['key' => 'username', 'title' => '用户名', 'width' => 120],
                ['key' => 'nickname', 'title' => '昵称', 'width' => 120],
                ['key' => 'email', 'title' => '邮箱', 'width' => 180],
                ['key' => 'phone', 'title' => '手机', 'width' => 140],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.status }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/member/members/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'status', 'status' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'created_at', 'title' => '注册时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/member/members/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1200)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '用户名/邮箱/手机/昵称', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部',
                    'clearable' => true,
                    'options' => [
                        ['label' => '启用', 'value' => 1],
                        ['label' => '禁用', 'value' => 0],
                    ],
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增会员'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/member/members/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/member/members')
                            ->post()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['创建成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑会员" : "新增会员" }}', $form);

        return success($schema->build());
    }
}
