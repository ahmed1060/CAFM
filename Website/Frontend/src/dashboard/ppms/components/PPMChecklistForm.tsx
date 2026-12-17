import { Spinner, VStack, Center } from "@chakra-ui/react";
import { FormProvider, useForm } from "react-hook-form";
import { useEffect } from "react";
import { useAddChecklist, useUpdateChecklist } from "../hooks/ppmsMutations";
import { useGetChecklist } from "../hooks/ppmsQueries";
import type { ChecklistFormValues } from "../types/ppms.types";
import AdditionalInfoSection from "./checklistForm/AdditionalInfoSection";
import AssignToAssetsSection from "./checklistForm/AssignToAssetsSection";
import BasicInfoSection from "./checklistForm/BasicInfoSection";
import MaintenanceTasksSection from "./checklistForm/MaintenanceTasksSection";
import { checklistSiteIdsPayload } from "../utils/checklistSites";
import { usePermissions } from "@/core/hooks/usePermissions";
import { isAxiosError } from "axios";

interface PPMChecklistFormProps {
  id?: string | number;
  ppmPlanId?: number;
  formId?: string;
  onSuccess?: (checklistId?: string | number) => void;
}

export default function PPMChecklistForm({
  id,
  ppmPlanId,
  formId,
  onSuccess,
}: PPMChecklistFormProps) {
  const { data: checklistData, isLoading } = useGetChecklist(id!);
  const { checkPermission } = usePermissions();
  const canPickSites = !!checkPermission("sites.view_list");
  const { mutate: addChecklist, isPending: isAdding } = useAddChecklist();
  const { mutate: updateChecklist, isPending: isUpdating } = useUpdateChecklist(
    id || "",
  );

  const methods = useForm<ChecklistFormValues>({
    defaultValues: {
      name: { en: "", ar: "" },
      description: "",
      frequency: 0,
      duration: 0,
      asset_assignment_type: "category",
      category_id: null,
      sub_category_id: null,
      asset_type_id: null,
      asset_id: null,
      site_ids: [],
      tasks: [],
      required_tools: [],
      safety_notes: "",
    },
  });

  const { reset, setError } = methods;

  // P1-33: a 422 on the compounds goes under the picker as well as in the toast.
  const showSiteError = (err: unknown) => {
    if (!isAxiosError(err)) return;
    const errors = err.response?.data?.errors as Record<string, string[]> | undefined;
    const key = errors && Object.keys(errors).find((k) => k === "site_ids" || k.startsWith("site_ids."));
    if (key && errors) setError("site_ids", { type: "server", message: errors[key][0] });
  };

  useEffect(() => {
    if (checklistData?.data?.data) {
      const checklist = checklistData.data.data;
      const numericDuration = Number(checklist?.duration?.split(" ")[0]) || 0;

      let catId = checklist.category_id;
      let subCatId = checklist.sub_category_id;
      let assetTypeId = (checklist as any).asset_type_id || checklist.asset_type?.id;

      if ((checklist as any).category_hierarchy) {
        const hierarchy = (checklist as any).category_hierarchy;
        catId = hierarchy.category?.id ?? catId;
        subCatId = hierarchy.sub_category?.id ?? subCatId;
        assetTypeId = hierarchy.type?.id ?? assetTypeId;
      } else if (checklist.category) {
        const cat = checklist.category;
        if (cat.level === 3) {
          assetTypeId = cat.id;
          subCatId = cat.parent_id ?? subCatId;
        } else if (cat.level === 2) {
          subCatId = cat.id;
          catId = cat.parent_id ?? catId;
        } else if (cat.level === 1) {
          catId = cat.id;
        }
      }

      reset({
        name: checklist.name,
        description: checklist.description || "",
        frequency: checklist.frequency,
        duration: numericDuration,
        asset_assignment_type: checklist.asset_id ? "specific" : "category",
        category_id: catId ?? null,
        sub_category_id: subCatId ?? undefined,
        asset_type_id: assetTypeId ?? undefined,
        asset_id: checklist.asset_id || null,
        site_ids: (checklist.site_ids ?? []).map(String),
        tasks:
          checklist.maintenance_tasks?.map((t: any) => ({
            id: t.id,
            name: t.name,
            description: t.description,
            required: t.required,
            task_group_id: t.task_group_id ?? t.task_group?.id ?? null,
            task_group: t.task_group ?? null,
          })) || [],
        required_tools: checklist.required_tools || [],
        safety_notes: checklist.safety_notes || "",
      });
    }
  }, [checklistData, reset]);

  if (id && isLoading) {
    return (
      <Center p={10}>
        <Spinner size="xl" />
      </Center>
    );
  }

  const onSubmit = (data: ChecklistFormValues) => {
    const payload = {
      ppm_plan_id: ppmPlanId,
      category_id: data.category_id,
      name: data.name,
      frequency: data.frequency,
      duration: data.duration ? `${data.duration} minutes` : undefined,
      safety_notes: data.safety_notes,
      description: data.description,
      required_tools: data.required_tools,
      asset_id: data.asset_id,
      site_ids: checklistSiteIdsPayload({
        site_ids: data.site_ids,
        asset_id: data.asset_id,
        canPickSites,
      }),
      asset_type_id: data.asset_type_id,
      sub_category_id: data.sub_category_id,
      maintenance_tasks: data.tasks.map((task, index) => ({
        ...task,
        task_group_id:
          task.task_group_id !== undefined &&
          task.task_group_id !== null &&
          task.task_group_id !== "null"
            ? Number(task.task_group_id)
            : null,
        order: index + 1,
      })),
    };

    if (id) {
      updateChecklist(payload, {
        onSuccess: (response) => {
          const checklistId = response?.data?.data?.id ?? id;
          onSuccess?.(checklistId);
        },
        onError: showSiteError,
      });
    } else {
      addChecklist(payload, {
        onSuccess: (response) => {
          const checklistId = response?.data?.data?.id;
          onSuccess?.(checklistId);
        },
        onError: showSiteError,
      });
    }
  };

  const onInvalid = (errors: any) => {
    console.error("ChecklistForm Validation Errors:", errors);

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

  const isPending = isAdding || isUpdating;

  return (
    <FormProvider {...methods}>
      <form id={formId} onSubmit={methods.handleSubmit(onSubmit, onInvalid)}>
        <VStack
          gap={4}
          alignItems="stretch"
          opacity={isPending ? 0.7 : 1}
          pointerEvents={isPending ? "none" : "auto"}>
          <BasicInfoSection />
          <AssignToAssetsSection isEdit={!!id} canPickSites={canPickSites} />
          <MaintenanceTasksSection />
          <AdditionalInfoSection />
        </VStack>
      </form>
    </FormProvider>
  );
}
