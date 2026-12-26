import { useEffect, useMemo } from "react";
import { useForm, Controller } from "react-hook-form";
import { useTranslation } from "react-i18next";
import {
  VStack,
  HStack,
  SimpleGrid,
  Input,
  Textarea,
  Text,
  Box,
  Flex,
  Spinner,
  Center,
  Badge,
  IconButton,
  Button,
} from "@chakra-ui/react";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  BaseRadioCard,
  BaseRadioCardRoot,
} from "@/core/components/ui/cards/BaseRadioCard";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import {
  planFormFieldErrors,
  planNeedsStartDate,
  type PlanFormErrorField,
} from "../../utils/planFormErrors";
import { dueDaysFor } from "../../utils/dueDays";
import { ppmsStatusOptions } from "../../utils/ppms.constants";
import { useGetAllAssets } from "@/dashboard/assets/hooks/assetsQueries";
import { useGetTaskGroups } from "@/dashboard/settings/hooks/taskGroupsQueries";
import {
  useGetAllChecklists,
  useGetChecklist,
  useGetPpmPlan,
} from "../../hooks/ppmsQueries";
import { useAddPPMPlan, useUpdatePPMPlan } from "../../hooks/ppmsMutations";
import {
  LuCalendar,
  LuClock,
  LuClipboardCheck,
  LuX,
  LuListChecks,
  LuLayers,
  LuWrench,
  LuBox,
  LuUserCheck,
} from "react-icons/lu";
import { VirtualizedList } from "@/core/utils/VirtualizedList";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";
import MachineScheduleFields from "@/dashboard/assets/industrial/MachineScheduleFields";
import {
  localizedName,
  useGetDepartmentOptions,
} from "@/dashboard/requests/hooks/departmentOptionsQuery";

interface PPMPlanFormValues {
  name: { en: string; ar: string };
  description: { en: string; ar: string };
  site_id: number;
  // A PPM plan belongs to a department, with an optional category (P1-32, contract C4).
  department_id?: number;
  department_category_id?: number | null;
  asset_ids: number[];
  frequency: number;
  next_due: string;
  estimated_duration: number;
  checklist_ids?: number[];
  status: number;
  service_class?: number | null;
  assign_due_days?: number | null;
  // V7 S4/S5: machine schedule (null = classic calendar plan)
  hours_interval?: number | null;
  calendar_every?: number | null;
}

interface PPMPlanFormProps {
  id?: string | number;
  onSuccess?: () => void;
  formId?: string;
  onLoadingChange?: (loading: boolean) => void;
}

export default function PPMPlanForm({
  id,
  onSuccess,
  formId,
  onLoadingChange,
}: PPMPlanFormProps) {
  const { t, i18n } = useTranslation("ppms");
  const planStatuses = useEnumOptions(ppmsStatusOptions);
  const currentLang = i18n.language as "en" | "ar";
  const { checkPermission } = usePermissions();
  const { mutate: addPPMPlan, isPending: isAdding } = useAddPPMPlan();
  const { mutate: updatePPMPlan, isPending: isUpdating } = useUpdatePPMPlan(
    id || "",
  );

  const { data: ppmPlan, isLoading: isLoadingPlan } = useGetPpmPlan(id!);

  const {
    register,
    control,
    handleSubmit,
    watch,
    reset,
    setValue,
    setError,
    trigger,
    formState: { errors, dirtyFields, isSubmitting: isFormSubmitting },
  } = useForm<PPMPlanFormValues>({
    defaultValues: {
      name: { en: "", ar: "" },
      description: { en: "", ar: "" },
      site_id: undefined,
      department_id: undefined,
      department_category_id: null,
      asset_ids: [],
      frequency: 3,
      next_due: "",
      estimated_duration: 1,
      checklist_ids: [],
      status: 1,
      service_class: null,
      assign_due_days: dueDaysFor(3).suggested,
      hours_interval: null,
      calendar_every: null,
    },
  });

  useEffect(() => {
    if (id && ppmPlan?.data?.data) {
      const plan = ppmPlan.data.data;
      reset({
        name: plan.name,
        description: plan.description || { en: "", ar: "" },
        site_id: plan.site_id,
        department_id: (plan as any).department_id ?? (plan as any).department?.id ?? undefined,
        department_category_id:
          (plan as any).department_category_id ?? (plan as any).department_category?.id ?? null,
        asset_ids: plan.assets?.map((a) => a.id) || [],
        frequency: plan.frequency,
        // V7 S5: a machine-schedule plan has no next_due; its start date is the form's Start Date.
        next_due: plan.next_due
          ? plan.next_due.split("T")[0]
          : (plan as any).start_date
            ? String((plan as any).start_date).split("T")[0]
            : "",
        estimated_duration: plan.estimated_duration || 1,
        checklist_ids: plan.checklists?.map((c: any) => c.id) || [],
        status: plan.status,
        service_class: plan.service_class ?? null,
        assign_due_days:
          plan.assign_due_days !== undefined && plan.assign_due_days !== null
            ? plan.assign_due_days
            : null,
        hours_interval: (plan as any).hours_interval ?? null,
        calendar_every: (plan as any).calendar_every ?? null,
      });
    }
  }, [id, ppmPlan, reset]);

  const isSubmitting = isAdding || isUpdating || isFormSubmitting;

  useEffect(() => {
    onLoadingChange?.(isSubmitting);
  }, [isSubmitting, onLoadingChange]);

  const dueDays = dueDaysFor(watch("frequency"), {
    hours: watch("hours_interval"),
    every: watch("calendar_every"),
  });
  // A new plan gets the days suggested for its schedule until the user types their own. A saved
  // plan keeps its days.
  const suggestedDays = dueDays.suggested;
  const daysTyped = !!dirtyFields.assign_due_days;
  useEffect(() => {
    if (!id && !daysTyped) {
      setValue("assign_due_days", suggestedDays);
    }
  }, [id, daysTyped, suggestedDays, setValue]);
  const selectedSiteId = watch("site_id");
  const { data: departments, isLoading: isLoadingDepartments } = useGetDepartmentOptions();
  const selectedDepartmentId = watch("department_id");
  const departmentOptions =
    departments?.map((department) => ({
      label: localizedName(department.name, i18n.language),
      value: String(department.id),
    })) ?? [];
  const departmentCategoryOptions =
    departments
      ?.find((department) => department.id === selectedDepartmentId)
      ?.categories?.map((category) => ({
        label: localizedName(category.name, i18n.language),
        value: String(category.id),
      })) ?? [];
  const selectedChecklistId = watch("checklist_ids")?.[0];
  const selectedAssetIds: number[] = watch("asset_ids") || [];

  const { data: sitesData, isLoading: isLoadingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );
  const { data: assetsData, isLoading: isLoadingAssets } = useGetAllAssets(
    { site_id: selectedSiteId },
    { enabled: !!selectedSiteId },
  );
  const { data: checklistsData, isLoading: isLoadingChecklists } =
    useGetAllChecklists({});
  const { data: singleChecklistData, isLoading: isLoadingSingleChecklist } =
    useGetChecklist(selectedChecklistId!);
  const { data: taskGroups } = useGetTaskGroups();

  const listChecklist = checklistsData?.data?.data?.find(
    (c) => Number(c.id) === Number(selectedChecklistId),
  );
  const selectedChecklist = singleChecklistData?.data?.data || listChecklist;

  const checklistGroupedTasks = useMemo(() => {
    const tasks = selectedChecklist?.maintenance_tasks;
    if (!tasks || tasks.length === 0) return { groups: [], ungrouped: [] };

    const groupsMap: Record<
      string,
      {
        id: string | number;
        name: string;
        order?: number;
        items: any[];
      }
    > = {};

    const ungrouped: any[] = [];

    tasks.forEach((task: any) => {
      const gid = task.task_group_id ?? task.task_group?.id;
      if (gid) {
        if (!groupsMap[String(gid)]) {
          const matched = taskGroups?.find((g) => String(g.id) === String(gid));
          const grp = task.task_group || matched;
          const groupName =
            grp?.name?.[currentLang] ||
            grp?.name?.en ||
            grp?.name?.ar ||
            `${t("tasks.task_group", { defaultValue: "Group" })} #${grp?.order ?? gid}`;

          groupsMap[String(gid)] = {
            id: gid,
            name: groupName,
            order: grp?.order ?? 999,
            items: [],
          };
        }
        groupsMap[String(gid)].items.push(task);
      } else {
        ungrouped.push(task);
      }
    });

    const sortedGroups = Object.values(groupsMap).sort(
      (a, b) => (a.order ?? 0) - (b.order ?? 0),
    );

    return {
      groups: sortedGroups,
      ungrouped,
    };
  }, [selectedChecklist?.maintenance_tasks, taskGroups, currentLang, t]);

  const selectedAssetsList = useMemo(() => {
    if (!selectedAssetIds || selectedAssetIds.length === 0) return [];
    const fetchedAssets = assetsData?.data?.data || [];
    const planAssets = ppmPlan?.data?.data?.assets || [];

    return selectedAssetIds.map((id) => {
      const found =
        fetchedAssets.find((a: any) => Number(a.id) === Number(id)) ||
        planAssets.find((a: any) => Number(a.id) === Number(id));
      return {
        id: Number(id),
        name: found?.name
          ? typeof found.name === "object"
            ? found.name[currentLang] || found.name.en || found.name.ar
            : found.name
          : `#${id}`,
        serial_number: found?.serial_number,
      };
    });
  }, [selectedAssetIds, assetsData, ppmPlan, currentLang]);

  const siteOptions =
    sitesData?.data?.data?.map((site) => ({
      label: site.name[currentLang],
      value: String(site.id),
    })) || [];

  const assetOptions =
    assetsData?.data?.data?.map((asset) => ({
      label: asset.name[currentLang],
      value: String(asset.id),
    })) || [];

  const checklistOptions =
    checklistsData?.data?.data?.map((checklist) => ({
      label:
        checklist.tasks_count !== undefined && checklist.tasks_count !== null
          ? `${checklist.name[currentLang]} (${t("form.errors.tasks_count", {
              count: checklist.tasks_count,
            })})`
          : checklist.name[currentLang],
      value: String(checklist.id),
    })) || [];

  const frequencyOptions = [
    {
      label: t("frequencies.daily"),
      value: 1,
      description: t("form.frequency_descriptions.daily"),
    },
    {
      label: t("frequencies.weekly"),
      value: 2,
      description: t("form.frequency_descriptions.weekly"),
    },
    {
      label: t("frequencies.monthly"),
      value: 3,
      description: t("form.frequency_descriptions.monthly"),
    },
    {
      label: t("frequencies.quarterly"),
      value: 4,
      description: t("form.frequency_descriptions.quarterly"),
    },
    {
      label: t("frequencies.annually"),
      value: 5,
      description: t("form.frequency_descriptions.annually"),
    },
  ];

  const statusOptions = planStatuses.map((opt) => ({ ...opt, value: String(opt.value) }));

  const serviceClassOptions = [
    { label: t("form.service_classes.soft"), value: "1" },
    { label: t("form.service_classes.hard"), value: "2" },
    { label: t("form.service_classes.none"), value: "" },
  ];

  const onSubmit = (data: PPMPlanFormValues) => {
    const formattedData = {
      ...data,
      // An empty description is sent as none: the API refuses {en: "", ar: ""}, which blocked
      // editing plans that came in through the template without one (found in V7 S7).
      description:
        data.description?.en?.trim() || data.description?.ar?.trim()
          ? data.description
          : null,
      assign_due_days:
        data.assign_due_days === null ||
        data.assign_due_days === undefined ||
        (data.assign_due_days as any) === "" ||
        isNaN(Number(data.assign_due_days))
          ? null
          : Math.round(Number(data.assign_due_days)),
    };

    // P1-34: show the server's 422 field errors (inactive site, start date,
    // assets with no covering checklist) under the fields they belong to.
    const showFieldErrors = (error: unknown) => {
      const fieldErrors = planFormFieldErrors(error);
      Object.entries(fieldErrors).forEach(([field, message]) => {
        setError(field as PlanFormErrorField, { type: "server", message });
      });
    };

    if (id) {
      updatePPMPlan(formattedData, {
        onSuccess: () => {
          onSuccess?.();
        },
        onError: showFieldErrors,
      });
    } else {
      addPPMPlan(formattedData, {
        onSuccess: () => {
          onSuccess?.();
        },
        onError: showFieldErrors,
      });
    }
  };

  if (id && isLoadingPlan) {
    return (
      <Center p={10}>
        <Spinner size="xl" />
      </Center>
    );
  }

  const onInvalid = (errors: any) => {
    const getFirstErrorName = (obj: any, prefix = ""): string | null => {
      const keys = Object.keys(obj);
      if (keys.length === 0) return null;
      const firstKey = keys[0];
      const value = obj[firstKey];
      const currentName = prefix ? `${prefix}.${firstKey}` : firstKey;
      if (value.message) return currentName;
      return getFirstErrorName(value, currentName);
    };

    const firstErrorName = getFirstErrorName(errors);
    if (firstErrorName) {
      const element = document.getElementsByName(firstErrorName)[0];
      if (element) {
        element.scrollIntoView({ behavior: "smooth", block: "center" });
        element.focus();
      }
    }
  };

  return (
    <form id={formId} onSubmit={handleSubmit(onSubmit, onInvalid)}>
      <VStack
        gap={8}
        align="stretch"
        opacity={isAdding || isUpdating ? 0.7 : 1}
        pointerEvents={isAdding || isUpdating ? "none" : "auto"}>
        <BaseCard title={t("form.basic_info")}>
          {/* ppm name */}
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            {/* name en */}
            <BaseField
              label={t("form.name_en")}
              error={errors.name?.en?.message}>
              <Input
                placeholder={t("form.name_placeholder")}
                {...register("name.en", {
                  required: t("form.errors.name_required"),
                })}
              />
            </BaseField>
            {/* name en */}
            <BaseField
              label={t("form.name_ar")}
              error={errors.name?.ar?.message}>
              <Input
                dir="rtl"
                placeholder={t("form.name_ar_placeholder")}
                {...register("name.ar", {
                  required: t("form.errors.name_required"),
                })}
              />
            </BaseField>
            {/* description */}
            <SimpleGrid
              columns={{ base: 1, md: 2 }}
              gap={4}
              gridColumn={{ base: "auto", md: "span 2" }}>
              {/* select description en */}
              <BaseField
                label={t("form.description_en")}
                error={errors.description?.en?.message}>
                <Textarea
                  placeholder={t("form.description_placeholder")}
                  {...register("description.en")}
                />
              </BaseField>
              {/* select description ar */}
              <BaseField
                label={t("form.description_ar")}
                error={errors.description?.ar?.message}>
                <Textarea
                  dir="rtl"
                  placeholder={t("form.description_ar_placeholder")}
                  {...register("description.ar")}
                />
              </BaseField>
            </SimpleGrid>
            {/* select site  */}
            <Controller
              control={control}
              name="site_id"
              rules={{ required: t("form.errors.site_required") }}
              render={({ field }) => (
                <BaseField
                  label={t("form.target_site")}
                  error={errors.site_id?.message}>
                  <BaseSelect
                    autoSelectSingle
                    placeholder={t("form.site_placeholder")}
                    options={siteOptions}
                    loading={isLoadingSites}
                    value={field.value ? [String(field.value)] : []}
                    onValueChange={(e) => field.onChange(Number(e.value[0]))}
                  />
                </BaseField>
              )}
            />
            {/* department (required) and its category (P1-32, contract C4) */}
            <Controller
              control={control}
              name="department_id"
              rules={{ required: t("form.errors.department_required") }}
              render={({ field }) => (
                <BaseField
                  label={t("form.department")}
                  error={errors.department_id?.message}>
                  <BaseSelect
                    autoSelectSingle
                    placeholder={t("form.department_placeholder")}
                    options={departmentOptions}
                    loading={isLoadingDepartments}
                    value={field.value ? [String(field.value)] : []}
                    onValueChange={(e) => {
                      field.onChange(e.value[0] ? Number(e.value[0]) : undefined);
                      setValue("department_category_id", null);
                    }}
                  />
                </BaseField>
              )}
            />
            {departmentCategoryOptions.length > 0 && (
              <Controller
                control={control}
                name="department_category_id"
                render={({ field }) => (
                  <BaseField label={t("form.category")}>
                    <BaseSelect
                      placeholder={t("form.category_placeholder")}
                      options={departmentCategoryOptions}
                      value={field.value ? [String(field.value)] : []}
                      onValueChange={(e) =>
                        field.onChange(e.value[0] ? Number(e.value[0]) : null)
                      }
                    />
                  </BaseField>
                )}
              />
            )}
            {/* select ppm service type  */}
            <Controller
              control={control}
              name="service_class"
              render={({ field }) => (
                <BaseField
                  label={t("form.service_class")}
                  error={errors.service_class?.message}>
                  <BaseSelect
                    placeholder={t("form.service_class_placeholder")}
                    options={serviceClassOptions}
                    value={field.value ? [String(field.value)] : []}
                    onValueChange={(e) => {
                      const val = e.value[0];
                      field.onChange(val ? Number(val) : null);
                    }}
                  />
                </BaseField>
              )}
            />
            {/* select multiple assets */}
            <Controller
              control={control}
              name="asset_ids"
              render={({ field }) => (
                <VStack align="stretch" gap={2} w="full">
                  <BaseField
                    label={t("form.assets")}
                    error={errors.asset_ids?.message}>
                    <BaseSelect
                      placeholder={t("form.asset_placeholder")}
                      options={assetOptions}
                      loading={isLoadingAssets}
                      multiple
                      value={field.value?.map(String) || []}
                      onValueChange={(e) => field.onChange(e.value.map(Number))}
                    />
                  </BaseField>

                  {selectedAssetsList.length > 0 && (
                    <VStack
                      align="stretch"
                      gap={2}
                      mt={1}
                      p={3}
                      borderWidth="1px"
                      borderColor="border.subtle"
                      borderRadius="lg"
                      bg="bg.subtle"
                      w="100%">
                      <HStack justify="space-between" align="center">
                        <HStack gap={1.5}>
                          <LuBox
                            size={16}
                            color="var(--chakra-colors-blue-500)"
                          />
                          <Text
                            fontSize="xs"
                            fontWeight="bold"
                            color="fg.muted">
                            {t("form.selected_assets") || "Selected Assets"} (
                            {selectedAssetsList.length})
                          </Text>
                        </HStack>
                        <Button
                          size="xs"
                          variant="ghost"
                          colorPalette="red"
                          onClick={() => field.onChange([])}>
                          {t("form.clear_all") || "Clear all"}
                        </Button>
                      </HStack>

                      <Box gap={2} flexWrap="wrap" w="full">
                        <VirtualizedList
                          height={200}
                          itemHeight={15}
                          items={selectedAssetsList}
                          renderItem={(asset) => (
                            <Badge
                              key={asset.id}
                              colorPalette="blue"
                              variant="subtle"
                              size="md"
                              py={1}
                              px={2.5}
                              borderRadius="md">
                              <HStack gap={1.5}>
                                <Text fontSize="xs" fontWeight="medium">
                                  {asset.name}
                                </Text>
                                {asset.serial_number && (
                                  <Text fontSize="10px" opacity={0.7}>
                                    ({asset.serial_number})
                                  </Text>
                                )}
                                <IconButton
                                  aria-label={t("form.remove_asset")}
                                  size="2xs"
                                  variant="ghost"
                                  colorPalette="red"
                                  onClick={() => {
                                    field.onChange(
                                      (field.value || []).filter(
                                        (id: number) =>
                                          Number(id) !== Number(asset.id),
                                      ),
                                    );
                                  }}>
                                  <LuX size={12} />
                                </IconButton>
                              </HStack>
                            </Badge>
                          )}
                        />
                      </Box>
                    </VStack>
                  )}
                </VStack>
              )}
            />
          </SimpleGrid>
        </BaseCard>

        <BaseCard title={t("form.schedule")}>
          <VStack align="stretch" gap={6}>
            <SimpleGrid columns={{ base: 1, md: 1 }} gap={4}>
              <Controller
                control={control}
                name="frequency"
                render={({ field }) => (
                  <BaseField label={t("form.frequency")}>
                    <BaseRadioCardRoot
                      value={String(field.value)}
                      onValueChange={(e) => {
                        field.onChange(Number(e.value));
                        void trigger("assign_due_days");
                      }}
                      w="full">
                      <SimpleGrid columns={{ base: 1, sm: 2 }} gap={4} w="full">
                        {frequencyOptions.map((opt) => (
                          <BaseRadioCard
                            key={opt.value}
                            value={String(opt.value)}
                            label={opt.label}
                            description={opt.description}
                          />
                        ))}
                      </SimpleGrid>
                    </BaseRadioCardRoot>
                  </BaseField>
                )}
              />

              <Controller
                control={control}
                name="status"
                rules={{ required: true }}
                render={({ field }) => (
                  <BaseField label={t("form.status")}>
                    <BaseSelect
                      options={statusOptions}
                      value={[String(field.value)]}
                      onValueChange={(e) => {
                        field.onChange(Number(e.value[0]));
                        // The start date is required only for an Active plan.
                        void trigger("next_due");
                      }}
                    />
                  </BaseField>
                )}
              />
            </SimpleGrid>

            {/* V7 / CAFM Industrial (S5): running hours, calendar per machine, or whichever first */}
            <MachineScheduleFields control={control} />

            <SimpleGrid columns={{ base: 1, md: 3 }} gap={4}>
              <BaseField
                label={t("form.start_date")}
                error={errors.next_due?.message}>
                <HStack w="full">
                  <Box flex={1}>
                    <Input
                      type="date"
                      {...register("next_due", {
                        validate: (value, values) =>
                          !planNeedsStartDate(values.status) ||
                          !!value ||
                          t("form.errors.start_date_required"),
                      })}
                    />
                  </Box>
                  <LuCalendar size={20} color="gray" />
                </HStack>
              </BaseField>
              <BaseField
                label={t("form.estimated_duration")}
                error={errors.estimated_duration?.message}>
                <HStack w="full">
                  <Box flex={1}>
                    <Input
                      type="number"
                      {...register("estimated_duration", {
                        required: t("form.errors.duration_required"),
                        valueAsNumber: true,
                        min: {
                          value: 1,
                          message: t("form.errors.duration_min"),
                        },
                        validate: (value) =>
                          Number.isFinite(value) ||
                          t("form.errors.duration_required"),
                      })}
                    />
                  </Box>
                  <LuClock size={20} color="gray" />
                </HStack>
              </BaseField>
              <BaseField
                label={t("form.assign_due_days")}
                helperText={t("form.assign_due_days_helper", { max: dueDays.max })}
                error={errors.assign_due_days?.message}>
                <HStack w="full">
                  <Box flex={1}>
                    <Input
                      type="number"
                      placeholder={t("form.assign_due_days_placeholder", {
                        days: dueDays.suggested,
                      })}
                      min={1}
                      max={dueDays.max}
                      step={1}
                      {...register("assign_due_days", {
                        setValueAs: (v) =>
                          v === "" || v === null || v === undefined
                            ? null
                            : Number(v),
                        // The limit follows the schedule, so it is read when the field is checked.
                        validate: (value, values) => {
                          if (value === null || value === undefined) {
                            return true;
                          }
                          const num = Number(value);
                          if (isNaN(num)) return true;
                          if (!Number.isInteger(num)) {
                            return t("form.errors.assign_due_days_integer");
                          }
                          if (num < 1) {
                            return t("form.errors.assign_due_days_min");
                          }
                          const { max } = dueDaysFor(values.frequency, {
                            hours: values.hours_interval,
                            every: values.calendar_every,
                          });
                          if (num > max) {
                            return t("form.errors.assign_due_days_max", { max });
                          }
                          return true;
                        },
                      })}
                    />
                  </Box>
                  <LuUserCheck size={20} color="gray" />
                </HStack>
              </BaseField>
            </SimpleGrid>
          </VStack>
        </BaseCard>
        {/* select checklist template */}
        <BaseCard title={t("form.checklist_template")}>
          <Controller
            control={control}
            name="checklist_ids"
            render={({ field }) => (
              <VStack align="stretch" gap={4} w="full">
                <BaseField error={errors.checklist_ids?.message}>
                  <BaseSelect
                    placeholder={t("form.checklist_placeholder")}
                    options={checklistOptions}
                    loading={isLoadingChecklists}
                    value={field.value?.[0] ? [String(field.value[0])] : []}
                    onValueChange={(e) => {
                      const val = e.value[0];
                      field.onChange(val ? [Number(val)] : []);
                    }}
                  />
                </BaseField>

                {isLoadingSingleChecklist &&
                  selectedChecklistId &&
                  !selectedChecklist && (
                    <Center p={4}>
                      <Spinner size="md" color="blue.500" />
                    </Center>
                  )}

                {selectedChecklist && (
                  <Box
                    p={5}
                    borderWidth="1px"
                    borderColor="blue.500/30"
                    borderRadius="xl"
                    bg="blue.50/30"
                    _dark={{ bg: "blue.950/20", borderColor: "blue.800/40" }}
                    shadow="sm"
                    transition="all 0.2s">
                    {/* Header */}
                    <HStack
                      justify="space-between"
                      align="flex-start"
                      mb={3}
                      flexWrap="wrap"
                      gap={2}>
                      <HStack gap={3}>
                        <Box
                          p={2.5}
                          borderRadius="lg"
                          bg="blue.100"
                          color="blue.600"
                          _dark={{ bg: "blue.900", color: "blue.300" }}>
                          <LuClipboardCheck size={22} />
                        </Box>
                        <VStack align="flex-start" gap={0.5}>
                          <Text fontWeight="bold" fontSize="md">
                            {typeof selectedChecklist.name === "object"
                              ? selectedChecklist.name[currentLang]
                              : selectedChecklist.name}
                          </Text>
                          {selectedChecklist.category?.name?.[currentLang] && (
                            <Text fontSize="xs" color="fg.muted">
                              {selectedChecklist.category.name[currentLang]}
                            </Text>
                          )}
                        </VStack>
                      </HStack>

                      <HStack gap={2}>
                        {selectedChecklist.tasks_count ||
                        selectedChecklist.maintenance_tasks_count ||
                        selectedChecklist.maintenance_tasks?.length ? (
                          <Badge
                            colorPalette="blue"
                            variant="solid"
                            size="md"
                            borderRadius="full"
                            px={3}>
                            <HStack gap={1}>
                              <LuListChecks size={14} />
                              <Text>
                                {t("form.errors.tasks_count", {
                                  count:
                                    selectedChecklist.tasks_count ??
                                    selectedChecklist.maintenance_tasks_count ??
                                    selectedChecklist.maintenance_tasks
                                      ?.length ??
                                    0,
                                })}
                              </Text>
                            </HStack>
                          </Badge>
                        ) : null}

                        <IconButton
                          aria-label={t("form.remove_selection")}
                          size="xs"
                          variant="ghost"
                          colorPalette="red"
                          borderRadius="full"
                          onClick={() => field.onChange([])}>
                          <LuX size={16} />
                        </IconButton>
                      </HStack>
                    </HStack>

                    {/* Description */}
                    {selectedChecklist.description && (
                      <Text fontSize="sm" color="fg.muted" mb={3}>
                        {typeof selectedChecklist.description === "object"
                          ? selectedChecklist.description[currentLang]
                          : selectedChecklist.description}
                      </Text>
                    )}

                    {/* Required Tools */}
                    {selectedChecklist.required_tools &&
                      selectedChecklist.required_tools.length > 0 && (
                        <HStack gap={2} mb={3} flexWrap="wrap">
                          <HStack
                            gap={1}
                            color="fg.muted"
                            fontSize="xs"
                            fontWeight="medium">
                            <LuWrench size={14} />
                            <Text>{t("form.tools")}</Text>
                          </HStack>
                          {selectedChecklist.required_tools.map(
                            (tool: string, idx: number) => (
                              <Badge
                                key={idx}
                                variant="outline"
                                size="xs"
                                colorPalette="gray">
                                {tool}
                              </Badge>
                            ),
                          )}
                        </HStack>
                      )}

                    {/* Maintenance Tasks List Preview */}
                    {selectedChecklist.maintenance_tasks &&
                      selectedChecklist.maintenance_tasks.length > 0 && (
                        <VStack
                          align="stretch"
                          gap={2.5}
                          mt={3}
                          pt={3}
                          borderTopWidth="1px"
                          borderColor="border.subtle">
                          <Text
                            fontSize="xs"
                            fontWeight="bold"
                            textTransform="uppercase"
                            letterSpacing="wider"
                            color="fg.muted">
                            {t("tasks.tasks_list") || "Tasks Overview"} (
                            {selectedChecklist.maintenance_tasks.length})
                          </Text>

                          <VStack
                            height="500px"
                            align="stretch"
                            gap={2.5}
                            overflowY="auto"
                            pe={1}>
                            {checklistGroupedTasks.groups.length > 0 ? (
                              <>
                                <VirtualizedList
                                  height="400px"
                                  itemHeight={60}
                                  items={checklistGroupedTasks.groups}
                                  renderItem={(group) => (
                                    <Box
                                      key={group.id}
                                      borderRadius="lg"
                                      borderWidth="1px"
                                      borderColor="border.subtle"
                                      overflow="hidden"
                                      bg="bg.panel">
                                      {/* Group Header */}
                                      <HStack
                                        justify="space-between"
                                        px={3}
                                        py={2}
                                        bg="gray.50"
                                        _dark={{ bg: "gray.800" }}
                                        borderBottomWidth="1px"
                                        borderColor="border.subtle">
                                        <HStack gap={2}>
                                          <Flex
                                            rounded="full"
                                            bg="blue.100"
                                            w="6"
                                            h="6"
                                            align="center"
                                            justify="center">
                                            <LuLayers
                                              size={13}
                                              color="var(--chakra-colors-blue-600)"
                                            />
                                          </Flex>
                                          <Text
                                            fontSize="xs"
                                            fontWeight="bold"
                                            color="fg.subtle">
                                            {group.name}
                                          </Text>
                                          {group.order !== undefined &&
                                            group.order !== 999 && (
                                              <Badge
                                                size="xs"
                                                variant="subtle"
                                                colorPalette="blue">
                                                #{group.order}
                                              </Badge>
                                            )}
                                        </HStack>
                                        <Badge size="xs" variant="outline">
                                          {group.items.length}{" "}
                                          {t("tasks.tasks_list", {
                                            defaultValue: "tasks",
                                          })}
                                        </Badge>
                                      </HStack>

                                      {/* Tasks in this group */}
                                      <VStack align="stretch" gap={1.5} p={2}>
                                        {/* {group.items.map( */}
                                        <VirtualizedList
                                          height="400px"
                                          itemHeight={60}
                                          items={group.items}
                                          renderItem={(
                                            task: any,
                                            idx: number,
                                          ) => (
                                            <HStack
                                              key={task.id || idx}
                                              p={2}
                                              borderRadius="md"
                                              bg="bg"
                                              borderWidth="1px"
                                              borderColor="border.subtle"
                                              fontSize="sm"
                                              justify="space-between">
                                              <HStack gap={2}>
                                                <Badge
                                                  size="xs"
                                                  variant="subtle"
                                                  colorPalette="gray">
                                                  #{idx + 1}
                                                </Badge>
                                                <VStack
                                                  align="start"
                                                  gap={0}
                                                  height={"full"}>
                                                  <Text
                                                    fontSize="xs"
                                                    fontWeight="medium">
                                                    {typeof task.name ===
                                                    "object"
                                                      ? task.name[
                                                          currentLang
                                                        ] ||
                                                        task.name.en ||
                                                        task.name.ar
                                                      : task.name}
                                                  </Text>
                                                  {task.description && (
                                                    <Text
                                                      fontSize="2xs"
                                                      color="fg.muted">
                                                      {task.description}
                                                    </Text>
                                                  )}
                                                </VStack>
                                              </HStack>
                                              {task.required && (
                                                <Badge
                                                  colorPalette="red"
                                                  variant="subtle"
                                                  size="xs">
                                                  {t("tasks.required")}
                                                </Badge>
                                              )}
                                            </HStack>
                                          )}
                                        />
                                      </VStack>
                                    </Box>
                                  )}
                                />

                                {checklistGroupedTasks.ungrouped.length > 0 && (
                                  <Box
                                    borderRadius="lg"
                                    borderWidth="1px"
                                    borderColor="border.subtle"
                                    overflow="hidden"
                                    bg="bg.panel">
                                    <HStack
                                      justify="space-between"
                                      px={3}
                                      py={2}
                                      bg="gray.50"
                                      _dark={{ bg: "gray.800" }}
                                      borderBottomWidth="1px"
                                      borderColor="border.subtle">
                                      <HStack gap={2}>
                                        <Flex
                                          rounded="full"
                                          bg="gray.200"
                                          w="6"
                                          h="6"
                                          align="center"
                                          justify="center">
                                          <LuListChecks
                                            size={13}
                                            color="var(--chakra-colors-gray-600)"
                                          />
                                        </Flex>
                                        <Text
                                          fontSize="xs"
                                          fontWeight="bold"
                                          color="fg.subtle">
                                          {t("tasks.ungrouped_tasks", {
                                            defaultValue:
                                              "General / Ungrouped Tasks",
                                          })}
                                        </Text>
                                      </HStack>
                                      <Badge size="xs" variant="outline">
                                        {checklistGroupedTasks.ungrouped.length}{" "}
                                        {t("tasks.tasks_list", {
                                          defaultValue: "tasks",
                                        })}
                                      </Badge>
                                    </HStack>

                                    <VStack align="stretch" gap={1.5} p={2}>
                                      {checklistGroupedTasks.ungrouped.map(
                                        (task: any, idx: number) => (
                                          <HStack
                                            key={task.id || idx}
                                            p={2}
                                            borderRadius="md"
                                            bg="bg"
                                            borderWidth="1px"
                                            borderColor="border.subtle"
                                            fontSize="sm"
                                            justify="space-between">
                                            <HStack gap={2}>
                                              <Badge
                                                size="xs"
                                                variant="subtle"
                                                colorPalette="gray">
                                                #{idx + 1}
                                              </Badge>
                                              <VStack align="start" gap={0}>
                                                <Text
                                                  fontSize="xs"
                                                  fontWeight="medium">
                                                  {typeof task.name === "object"
                                                    ? task.name[currentLang] ||
                                                      task.name.en ||
                                                      task.name.ar
                                                    : task.name}
                                                </Text>
                                                {task.description && (
                                                  <Text
                                                    fontSize="2xs"
                                                    color="fg.muted">
                                                    {task.description}
                                                  </Text>
                                                )}
                                              </VStack>
                                            </HStack>
                                            {task.required && (
                                              <Badge
                                                colorPalette="red"
                                                variant="subtle"
                                                size="xs">
                                                {t("tasks.required")}
                                              </Badge>
                                            )}
                                          </HStack>
                                        ),
                                      )}
                                    </VStack>
                                  </Box>
                                )}
                              </>
                            ) : (
                              selectedChecklist.maintenance_tasks.map(
                                (task: any, idx: number) => (
                                  <HStack
                                    key={task.id || idx}
                                    p={2.5}
                                    borderRadius="md"
                                    bg="bg.panel"
                                    borderWidth="1px"
                                    borderColor="border.subtle"
                                    fontSize="sm"
                                    justify="space-between">
                                    <HStack gap={2.5}>
                                      <Badge
                                        size="xs"
                                        variant="subtle"
                                        colorPalette="gray">
                                        #{idx + 1}
                                      </Badge>
                                      <Text fontSize="sm" fontWeight="medium">
                                        {typeof task.name === "object"
                                          ? task.name[currentLang] ||
                                            task.name.en ||
                                            task.name.ar
                                          : task.name}
                                      </Text>
                                    </HStack>
                                    {task.required && (
                                      <Badge
                                        colorPalette="red"
                                        variant="subtle"
                                        size="xs">
                                        {t("tasks.required")}
                                      </Badge>
                                    )}
                                  </HStack>
                                ),
                              )
                            )}
                          </VStack>
                        </VStack>
                      )}
                  </Box>
                )}
              </VStack>
            )}
          />
        </BaseCard>
      </VStack>
    </form>
  );
}
