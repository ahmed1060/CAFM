import { useForm, Controller, useFieldArray, useWatch } from "react-hook-form";
import { useTranslation } from "react-i18next";
import {
  VStack,
  SimpleGrid,
  Input,
  Textarea,
  Box,
  Button,
  Heading,
  HStack,
  IconButton,
  Text,
  Center,
  Spinner,
  Badge,
} from "@chakra-ui/react";
import { Checkbox } from "@/core/components/ui/checkbox";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  useAddWorkPermit,
  useUpdateWorkPermit,
} from "../../hooks/safetyMutations";
import { useGetWorkPermitDetails } from "../../hooks/safetyQueries";
import { useGetAssetCategories, useSiteCategoryIds } from "@/dashboard/assets/hooks/assetsQueries";
import { categoriesForSite, notUsedAtSite } from "@/dashboard/assets/utils/siteCategories";
import { LuPlus, LuTrash2 } from "react-icons/lu";
import { useEffect, useState } from "react";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import type {
  WorkPermitFormProps,
  WorkPermitFormValues,
} from "../../types/safety.types";
import {
  permitTypeOptions,
  safetyCategoryOptions,
} from "../../utils/saftey.constants";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { usePermissions } from "@/core/hooks/usePermissions";

export default function WorkPermitForm({
  id,
  onSuccess,
  formId,
}: WorkPermitFormProps) {
  const { t, i18n } = useTranslation("safety");
  const currentLang = i18n.language as "en" | "ar";
  const { checkPermission } = usePermissions();

  const { data: workPermitData, isLoading: isLoadingDetails } =
    useGetWorkPermitDetails(id!);
  const workPermit = workPermitData?.data?.data;

  const { mutate: addWorkPermit, isPending: isAdding } = useAddWorkPermit();
  const { mutate: updateWorkPermit, isPending: isUpdating } =
    useUpdateWorkPermit(id!);
  const { data: categoriesData, isLoading: isLoadingCategories } =
    useGetAssetCategories({});

  const { data: sitesData, isLoading: isLoadingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const {
    register,
    control,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<WorkPermitFormValues>({
    defaultValues: {
      name: "",
      description: "",
      category: "",
      work_type: "",
      site: "",
      asset_category_id: "",
      mandatory: false,
      tasks: [],
    },
  });

  const { fields, append, remove } = useFieldArray({
    control,
    name: "tasks",
  });

  // CC-27: only the categories the chosen site uses.
  const siteId = useWatch({ control, name: "site" });
  const assetCategoryId = useWatch({ control, name: "asset_category_id" });
  const { offered, isLoading: isLoadingSiteCategories } = useSiteCategoryIds([siteId]);

  const categoryOptions =
    categoriesForSite(categoriesData?.data?.data, offered, assetCategoryId)
      .filter((cat) => cat?.parent_id === null)
      .map((cat) => ({
        label: cat.name[currentLang] || cat.name.en || cat.name.ar,
        value: String(cat.id),
      }));

  const siteOptions =
    sitesData?.data?.data?.map((site) => ({
      label: site.name[currentLang] || site.name.en || site.name.ar,
      value: String(site.id),
    })) || [];

  useEffect(() => {
    if (id && workPermitData?.data?.data) {
      reset({
        name: workPermit?.name,
        description: workPermit?.description || "",
        category: workPermit?.category_id,
        work_type: workPermit?.work_type ?? "",
        site: workPermit?.site?.id,
        asset_category_id: workPermit?.asset_category_id,
        mandatory:
          workPermit?.mandatory ?? (workPermit as any).is_mandatory ?? false,
        tasks:
          workPermit?.tasks?.map((t) => ({
            name: t.name,
            description: t.description || "",
            required: t.required,
            order: t.order,
            task_id: t.id,
            work_type: t.work_type,
          })) || [],
      });
    }
  }, [workPermitData, reset, id]);

  const handleAddTask = () => {
    append({
      name: { en: "", ar: "" },
      description: "",
      required: true,
      order: fields.length + 1,
    });
  };

  const onSubmit = (data: WorkPermitFormValues) => {
    const payload = {
      ...data,
      category: Number(data.category),
      work_type: data.work_type ? Number(data.work_type) : null,
      site_id: data.site ? Number(data.site) : null,
      // Existing tasks keep their id and work type; new ones have neither (P1-23, FRM-12).
      tasks: data.tasks.map(({ task_id, work_type, ...task }) => ({
        ...task,
        ...(task_id != null ? { id: task_id } : {}),
        ...(work_type != null ? { work_type } : {}),
      })),
    };

    if (id) {
      updateWorkPermit(payload, {
        onSuccess: () => onSuccess?.(),
      });
    } else {
      addWorkPermit(payload, {
        onSuccess: () => onSuccess?.(),
      });
    }
  };

  const isPending = isAdding || isUpdating;
  const [isOpen, setIsOpen] = useState(false);
  const [selectedTask, setSelectedTask] = useState<number | null>(null);

  if (id && isLoadingDetails) {
    return (
      <Center p={10}>
        <Spinner size="xl" />
      </Center>
    );
  }

  const onInvalid = (errors: any) => {
    console.error("WorkPermitForm Validation Errors:", errors);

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
        opacity={isPending ? 0.7 : 1}
        pointerEvents={isPending ? "none" : "auto"}>
        {/* basic information */}
        <BaseCard title={t("create_work_permit.basic_info")}>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            {/* name */}
            <Box gridColumn={{ base: "span 2", md: "span 1" }}>
              <BaseField
                label={t("work_permit.table.name")}
                error={errors.name?.message}>
                <Controller
                  name="name"
                  control={control}
                  rules={{
                    required: t("create_work_permit.errors.required", {
                      defaultValue: "This field is required",
                    }),
                  }}
                  render={({ field }) => (
                    <Input
                      placeholder={t("work_permit.table.name")}
                      value={field.value || ""}
                      onChange={field.onChange}
                    />
                  )}
                />
              </BaseField>
            </Box>

            {/* select Site */}
            <Box gridColumn={{ base: "span 2", md: "span 1" }}>
              <BaseField
                label={t("create_work_permit.site")}
                error={errors.site?.message}>
                <Controller
                  name="site"
                  control={control}
                  rules={{
                    required: t("create_work_permit.errors.site_required", {
                      defaultValue: t("create_work_permit.errors.required", {
                        defaultValue: "This field is required",
                      }),
                    }),
                  }}
                  render={({ field }) => (
                    <BaseSelect
                      autoSelectSingle
                      name={field.name}
                      options={siteOptions}
                      loading={isLoadingSites}
                      placeholder={t("create_work_permit.placeholders.site")}
                      value={field.value ? [String(field.value)] : []}
                      onValueChange={(e) => field.onChange(e.value[0])}
                    />
                  )}
                />
              </BaseField>
            </Box>

            {/* permit type (CLS-07): one saved without it can still be edited without it */}
            <Box gridColumn={{ base: "span 2", md: "span 1" }}>
              <Controller
                control={control}
                name="work_type"
                rules={{
                  required:
                    !id || workPermit?.work_type
                      ? t("create_work_permit.errors.required", {
                          defaultValue: "This field is required",
                        })
                      : false,
                }}
                render={({ field }) => (
                  <BaseField
                    label={t("work_permit.permit_type.label")}
                    error={errors.work_type?.message}>
                    <BaseSelect
                      placeholder={t("work_permit.permit_type.select")}
                      options={permitTypeOptions.map((option) => ({
                        label: t(
                          `work_permit.permit_type.types.${option.label}`,
                        ),
                        value: String(option.value),
                      }))}
                      value={field.value ? [String(field.value)] : []}
                      onValueChange={(e) => field.onChange(e.value[0])}
                    />
                  </BaseField>
                )}
              />
            </Box>

            {/* safety category */}
            <Box gridColumn={{ base: "span 2", md: "span 1" }}>
              <Controller
                control={control}
                name="category"
                rules={{
                  required: t("create_work_permit.errors.required", {
                    defaultValue: "This field is required",
                  }),
                }}
                render={({ field }) => (
                  <BaseField
                    label={t("work_permit.table.category")}
                    error={errors.category?.message}>
                    <BaseSelect
                      placeholder={t("work_permit.filters.category")}
                      options={safetyCategoryOptions.map((option) => ({
                        ...option,
                        label: t(
                          `work_permit.filters.categories.${option.label}`,
                        ),
                      }))}
                      value={[field.value as string]}
                      onValueChange={(e) => field.onChange(e.value[0])}
                    />
                  </BaseField>
                )}
              />
            </Box>

            {/* asset category */}
            <Box gridColumn={{ base: "span 2", md: "span 1" }}>
              <Controller
                control={control}
                name={"asset_category_id"}
                rules={{
                  required: t("create_work_permit.errors.required", {
                    defaultValue: "This field is required",
                  }),
                }}
                render={({ field: taskField }) => (
                  <BaseField
                    label={t("create_work_permit.asset_category")}
                    helperText={
                      notUsedAtSite(offered, taskField.value)
                        ? t("create_work_permit.category_not_at_site")
                        : undefined
                    }
                    error={errors.asset_category_id?.message}>
                    <BaseSelect
                      autoSelectSingle
                      placeholder={t("create_work_permit.asset_category")}
                      options={categoryOptions || []}
                      loading={isLoadingCategories || isLoadingSiteCategories}
                      value={[String(taskField.value)]}
                      onValueChange={(e) =>
                        taskField.onChange(Number(e.value[0]))
                      }
                    />
                  </BaseField>
                )}
              />
            </Box>

            {/* description */}
            <Box gridColumn="span 2">
              <BaseField
                label={t("create_work_permit.description_en")}
                error={errors.description?.message}>
                <Controller
                  control={control}
                  name="description"
                  rules={{
                    required: t("create_work_permit.errors.required", {
                      defaultValue: "This field is required",
                    }),
                  }}
                  render={({ field }) => (
                    <Textarea
                      placeholder={t("create_work_permit.description_en")}
                      value={field.value || ""}
                      onChange={field.onChange}
                    />
                  )}
                />
              </BaseField>
            </Box>
            {/* mandatory checklist */}
            <Box gridColumn="span 2">
              <Controller
                control={control}
                name="mandatory"
                render={({ field }) => (
                  <Checkbox
                    checked={field.value}
                    onCheckedChange={(e) => field.onChange(e.checked)}
                    colorScheme="brand">
                    {t("create_work_permit.mandatory_checklist")}
                  </Checkbox>
                )}
              />
            </Box>
          </SimpleGrid>
        </BaseCard>

        {/* taskes list */}
        <BaseCard
          title={
            <HStack justifyContent="space-between" width="full">
              <Heading size="md">
                {t("work_permit.details.checklist_items.title")}
              </Heading>
              <Button size="sm" onClick={handleAddTask} type="button">
                <LuPlus />
                {t("create_work_permit.tasks.add_task")}
              </Button>
            </HStack>
          }>
          <VStack align="stretch" gap={6}>
            {fields.length === 0 && (
              <Box
                textAlign="center"
                py={10}
                bg="gray.50"
                rounded="lg"
                border="1px dashed"
                borderColor="gray.300">
                <Text color="gray.500">
                  {t("create_work_permit.tasks.no_tasks")}
                </Text>
              </Box>
            )}

            {/* confirmation dialog */}
            <BaseDialog
              title={t("create_work_permit.tasks.delete_title")}
              description={t("create_work_permit.tasks.delete_description")}
              open={isOpen}
              onOpenChange={(details) => setIsOpen(details.open)}>
              <VStack align="stretch" gap={4}>
                <Text fontSize="sm">
                  {t("create_work_permit.tasks.delete_confirm")}
                </Text>
                <HStack justifyContent="flex-end" gap={3}>
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => setIsOpen(false)}
                    disabled={isPending}>
                    {t("create_work_permit.actions.cancel")}
                  </Button>
                  <Button
                    colorPalette="red"
                    variant="solid"
                    size="sm"
                    onClick={() => {
                      remove(selectedTask!);
                      setIsOpen(false);
                    }}
                    loading={isPending}
                    disabled={isPending}>
                    {t("create_work_permit.tasks.delete_button")}
                  </Button>
                </HStack>
              </VStack>
            </BaseDialog>

            {/* checklist tasks */}
            {fields.map((field, index) => (
              <Box
                key={field.id}
                p={5}
                bg="bg"
                rounded="xl"
                border="1px solid"
                borderColor="border"
                shadow="sm"
                transition="all 0.2s"
                _hover={{ shadow: "md", borderColor: "brand.500" }}>
                <HStack justifyContent="space-between" mb={5}>
                  <Badge size="sm" color="fg.main" colorPalette="green">
                    {t("create_work_permit.tasks.task_number")} {index + 1}
                  </Badge>
                  <IconButton
                    aria-label="Remove Task"
                    variant="ghost"
                    colorPalette="red"
                    size="sm"
                    onClick={() => {
                      setIsOpen(true);
                      setSelectedTask(index);
                    }}
                    _hover={{ bg: "red.50", _dark: { bg: "red.900/30" } }}
                    bg="red.100">
                    <LuTrash2 />
                  </IconButton>
                </HStack>

                <SimpleGrid columns={{ base: 1, md: 2 }} gap={5}>
                  <Box gridColumn={{ base: "span 2", md: "span 1" }}>
                    <BaseField
                      label={t("create_work_permit.tasks.task_name_en")}
                      error={errors.tasks?.[index]?.name?.en?.message}>
                      <Input
                        placeholder={t("create_work_permit.tasks.task_name_en")}
                        {...register(`tasks.${index}.name.en` as const, {
                          required: t("create_work_permit.errors.required", {
                            defaultValue: "This field is required",
                          }),
                        })}
                      />
                    </BaseField>
                  </Box>
                  <Box gridColumn={{ base: "span 2", md: "span 1" }}>
                    <BaseField
                      label={t("create_work_permit.tasks.task_name_ar")}
                      error={errors.tasks?.[index]?.name?.ar?.message}>
                      <Input
                        placeholder={t("create_work_permit.tasks.task_name_ar")}
                        {...register(`tasks.${index}.name.ar` as const, {
                          required: t("create_work_permit.errors.required", {
                            defaultValue: "This field is required",
                          }),
                        })}
                      />
                    </BaseField>
                  </Box>

                  <Box gridColumn={{ base: "span 2", md: "span 1" }}>
                    <BaseField
                      label={t("create_work_permit.tasks.order")}
                      error={errors.tasks?.[index]?.order?.message}>
                      <Input
                        type="number"
                        {...register(`tasks.${index}.order` as const, {
                          valueAsNumber: true,
                        })}
                      />
                    </BaseField>
                  </Box>

                  <Box gridColumn="span 2">
                    <BaseField
                      label={t("create_work_permit.description_en")}
                      error={errors.tasks?.[index]?.description?.message}>
                      <Textarea
                        placeholder={t("create_work_permit.description_en")}
                        {...register(`tasks.${index}.description` as const)}
                      />
                    </BaseField>
                  </Box>

                  <Box gridColumn="span 2">
                    <Controller
                      control={control}
                      name={`tasks.${index}.required` as const}
                      render={({ field: taskField }) => (
                        <Checkbox
                          checked={taskField.value}
                          onCheckedChange={(e) => taskField.onChange(e.checked)}
                          colorScheme="brand">
                          {t("create_work_permit.tasks.is_required")}
                        </Checkbox>
                      )}
                    />
                  </Box>
                </SimpleGrid>
              </Box>
            ))}
          </VStack>
        </BaseCard>
      </VStack>
    </form>
  );
}
