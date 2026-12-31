import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Controller, useWatch } from "react-hook-form";
import type { Control, FieldErrors, UseFormSetValue } from "react-hook-form";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useTranslation } from "react-i18next";
import type { UpdateUserPayload } from "../types/users.types";
import { Badge, Box, Button, HStack, IconButton, Text, VStack } from "@chakra-ui/react";
import { useGetDepartments } from "../hooks/departmentsQueries";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { LuX, LuStar } from "react-icons/lu";
import { usePermissions } from "@/core/hooks/usePermissions";
import { departmentsForUser, keepFittingDepartments } from "../utils/departmentsForUser";

/** The buttons on the main site's solid chip take its text color, or they cannot be seen on it. */
const ON_SOLID = { color: "inherit", _hover: { bg: "whiteAlpha.300" } } as const;

interface CompanyAndSiteAssignmentProps {
  control: Control<UpdateUserPayload>;
  setValue: UseFormSetValue<UpdateUserPayload>;
  errors: FieldErrors<UpdateUserPayload>;
  isEditMode?: boolean;
  isDisabled?: boolean;
}

export default function CompanyAndSiteAssignment({
  control,
  setValue,
  errors,
  isEditMode = false,
  isDisabled = false,
}: CompanyAndSiteAssignmentProps) {
  const { i18n, t } = useTranslation("users");
  const lang = i18n.language as "ar" | "en";
    const { checkPermission } = usePermissions();
  

  const role = useWatch({
    control,
    name: "role",
  });

  const selectedSiteIds =
    useWatch({
      control,
      name: "site_ids",
    }) || [];

  const selectedDepartmentIds =
    useWatch({
      control,
      name: "department_ids",
    }) || [];

  const companyId = useWatch({
    control,
    name: "company_id",
  });

  const primarySiteId = useWatch({
    control,
    name: "current_site_id",
  });

  const { data: sitesData, isLoading: sitesLoading } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );
  const { data: departments, isLoading: depsLoading } = useGetDepartments({
    enabled: checkPermission("departments.view_list"),
  });
  const { data: companiesData, isLoading: companiesLoading } = useGetAllCompanies(
    {},
  );

  const siteOptions =
    sitesData?.data?.data?.map((s) => ({
      label: s.name?.[lang] ?? s.name?.en,
      value: String(s.id),
    })) ?? [];

  // Only the departments the chosen sites (or the admin's company) offer.
  const allowedDepartments = departmentsForUser(departments, {
    role,
    companyId,
    siteIds: selectedSiteIds,
  });
  const departmentOptions = allowedDepartments.map((d) => ({
    label: d.name?.[lang] || d.name?.en,
    value: String(d.id),
  }));
  const departmentName = (id: number) => {
    const department = departments?.find((d) => d.id === id);
    return department?.name?.[lang] || department?.name?.en || `#${id}`;
  };
  const needsWorkplaceFirst = role === "admin" ? !companyId : selectedSiteIds.length === 0;

  /** After the sites or the company change, a department they don't offer is taken off. */
  const dropDepartmentsThatNoLongerFit = (change: { siteIds?: number[]; companyId?: number }) => {
    const kept = keepFittingDepartments(selectedDepartmentIds, departments, {
      role,
      companyId,
      siteIds: selectedSiteIds,
      ...change,
    });
    if (kept.length !== selectedDepartmentIds.length) {
      setValue("department_ids", kept, { shouldDirty: true });
    }
  };

  const companyOptions =
    companiesData?.data?.data?.map((c) => ({
      label: c.name,
      value: String(c.id),
    })) ?? [];

  // The server names one wrong department as department_ids.0, .1...
  const departmentError =
    errors.department_ids?.message ??
    (Array.isArray(errors.department_ids)
      ? errors.department_ids.find((error) => error?.message)?.message
      : undefined);

  const isAdmin = role === "admin";
  const allowedIds = allowedDepartments.map((d) => d.id);
  const allPicked = allowedIds.every((id) => selectedDepartmentIds.map(Number).includes(id));

  return (
    <BaseCard
      title={t("add_user.assignment.title", {
        defaultValue: "Company & Site Assignment",
      })}
      rounded="xl">
      <VStack w="full" spaceY="4" pt="4">
        {isAdmin ? (
          <Controller
            name="company_id"
            control={control}
            rules={
              isEditMode
                ? {}
                : {
                    required: t("add_user.company_site.company_error", {
                      defaultValue: "Company is required",
                    }),
                  }
            }
            render={({ field }) => (
              <VStack w="full" align="start" gap="1">
                <BaseSelect
                  autoSelectSingle={!isEditMode}
                  options={[
                    {
                      label: t("add_user.company_site.select_company", {
                        defaultValue: "Select Company",
                      }),
                      value: "",
                    },
                    ...companyOptions,
                  ]}
                  placeholder={t("add_user.company_site.select_company", {
                    defaultValue: "Select Company",
                  })}
                  loading={companiesLoading}
                  disabled={isDisabled}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(details) => {
                    const val = details.value[0];
                    const newCompanyId = val ? Number(val) : undefined;
                    field.onChange(newCompanyId);
                    dropDepartmentsThatNoLongerFit({ companyId: newCompanyId });
                  }}
                />
                {errors.company_id && (
                  <Text fontSize="xs" color="red.500">
                    {errors.company_id.message}
                  </Text>
                )}
              </VStack>
            )}
          />
        ) : (
          <VStack w="full" align="stretch" gap="4">
            <Controller
              name="site_ids"
              control={control}
              rules={
                isEditMode
                  ? {}
                  : {
                      required: t("add_user.company_site.site_error", {
                        defaultValue: "At least one site is required",
                      }),
                    }
              }
              render={({ field }) => (
                <VStack w="full" align="start" gap="1">
                  <BaseSelect
                    autoSelectSingle={!isEditMode}
                    multiple
                    options={siteOptions}
                    placeholder={t("add_user.company_site.select_site", {
                      defaultValue: "Select Sites",
                    })}
                    loading={sitesLoading}
                    disabled={isDisabled}
                    value={field.value?.map(String) || []}
                    onValueChange={(details) => {
                      const newIds = details.value.map(Number);
                      field.onChange(newIds);
                      dropDepartmentsThatNoLongerFit({ siteIds: newIds });

                      // If primary site is removed, or if it was empty and we just added one, set primary
                      if (
                        newIds.length > 0 &&
                        (!primarySiteId ||
                          !newIds.includes(Number(primarySiteId)))
                      ) {
                        control._formValues.current_site_id = newIds[0];
                      }
                    }}
                  />
                  {errors.site_ids && (
                    <Text fontSize="xs" color="red.500">
                      {errors.site_ids.message}
                    </Text>
                  )}
                </VStack>
              )}
            />

            {selectedSiteIds.length > 0 && (
              <Box>
                <Text fontSize="sm" fontWeight="medium" mb="2">
                  {t("add_user.assignment.selected_sites", {
                    defaultValue: "Assigned Sites",
                  })}
                  :
                </Text>
                <HStack wrap="wrap" gap="2">
                  {selectedSiteIds.map((id) => {
                    const site = siteOptions.find(
                      (o) => Number(o.value) === id,
                    );
                    const isPrimary = Number(primarySiteId) === id;
                    return (
                      <Controller
                        key={id}
                        name="site_ids"
                        control={control}
                        render={({ field }) => (
                          <Badge
                            colorPalette={isPrimary ? "brand" : "gray"}
                            variant={isPrimary ? "solid" : "surface"}
                            px="3"
                            py="1"
                            borderRadius="lg"
                            display="flex"
                            alignItems="center"
                            gap="2">
                            <Text fontSize="xs">{site?.label || id}</Text>
                            <HStack gap="1">
                              <Controller
                                name="current_site_id"
                                control={control}
                                render={({ field: primaryField }) => (
                                  <IconButton
                                    size="xs"
                                    variant="ghost"
                                    colorPalette={isPrimary ? undefined : "brand"}
                                    {...(isPrimary && ON_SOLID)}
                                    aria-label={t("add_user.company_site.set_primary")}
                                    onClick={() => primaryField.onChange(id)}>
                                    <LuStar
                                      fill={isPrimary ? "currentColor" : "none"}
                                    />
                                  </IconButton>
                                )}
                              />
                              <IconButton
                                size="xs"
                                variant="ghost"
                                colorPalette={isPrimary ? undefined : "red"}
                                {...(isPrimary && ON_SOLID)}
                                aria-label={t("add_user.company_site.remove_site")}
                                onClick={() => {
                                  const newIds = (field.value || []).filter(
                                    (i: number) => i !== id,
                                  );
                                  field.onChange(newIds);
                                  dropDepartmentsThatNoLongerFit({ siteIds: newIds });
                                  if (isPrimary) {
                                    control._formValues.current_site_id =
                                      newIds[0] || undefined;
                                  }
                                }}
                                disabled={isDisabled}>
                                <LuX />
                              </IconButton>
                            </HStack>
                          </Badge>
                        )}
                      />
                    );
                  })}
                </HStack>
                {errors.current_site_id && (
                  <Text fontSize="xs" color="red.500" mt="1">
                    {errors.current_site_id.message}
                  </Text>
                )}
              </Box>
            )}
          </VStack>
        )}
        {/* A user can work in several departments: sending one would take the others away. */}
        <VStack w="full" align="stretch" gap="4">
          <Controller
            name="department_ids"
            control={control}
            render={({ field }) => (
              <VStack w="full" align="start" gap="1">
                <BaseSelect
                  multiple
                  options={[...departmentOptions]}
                  placeholder={t("add_user.company_site.select_departments", {
                    defaultValue: "Select Departments",
                  })}
                  loading={depsLoading}
                  disabled={isDisabled || needsWorkplaceFirst}
                  value={
                    Array.isArray(field.value) ? field.value.map(String) : []
                  }
                  onValueChange={(details) => {
                    const newIds = details.value.map(Number);
                    field.onChange(newIds);
                  }}
                />
                {/* Only the departments of the chosen sites, or of the admin's company. */}
                {allowedIds.length > 1 && !isDisabled && (
                  <Button
                    type="button"
                    size="xs"
                    variant="ghost"
                    colorPalette="brand"
                    onClick={() => field.onChange(allPicked ? [] : allowedIds)}>
                    {t(
                      allPicked
                        ? "add_user.company_site.clear_departments"
                        : "add_user.company_site.select_all_departments",
                    )}
                  </Button>
                )}
                {needsWorkplaceFirst && (
                  <Text fontSize="xs" color="fg.muted">
                    {role === "admin"
                      ? t("add_user.company_site.choose_company_first")
                      : t("add_user.company_site.choose_site_first")}
                  </Text>
                )}
                {departmentError && (
                  <Text fontSize="xs" color="red.500">
                    {departmentError}
                  </Text>
                )}
              </VStack>
            )}
          />
          {/* selected departments items*/}
          <HStack flexWrap="wrap" gap={2}>
            {selectedDepartmentIds?.map((id) => {
              return (
                <Controller
                  key={id}
                  name="department_ids"
                  control={control}
                  render={({ field }) => (
                    <HStack
                      key={id}
                      bg="gray.200"
                      px={2}
                      py={1}
                      borderRadius="md">
                      <Text fontSize="sm">{departmentName(id)}</Text>
                      <IconButton
                        aria-label={t("add_user.company_site.remove_selection")}
                        size="xs"
                        variant="ghost"
                        colorPalette="red"
                        onClick={() => {
                          const newIds = (
                            Array.isArray(field.value) ? field.value : []
                          ).filter((i: number) => i !== id);
                          field.onChange(newIds);
                        }}>
                        <LuX />
                      </IconButton>
                    </HStack>
                  )}
                />
              );
            })}
          </HStack>
        </VStack>
      </VStack>
    </BaseCard>
  );
}
