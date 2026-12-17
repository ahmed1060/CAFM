import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Controller, useWatch } from "react-hook-form";
import type { Control, FieldErrors } from "react-hook-form";
import { useGetSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useTranslation } from "react-i18next";
import type { UpdateUserPayload } from "../types/users.types";
import { Badge, Box, HStack, IconButton, Text, VStack } from "@chakra-ui/react";
import { useGetDepartments } from "../hooks/departmentsQueries";
import { useGetCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { LuX, LuStar } from "react-icons/lu";
import { usePermissions } from "@/core/hooks/usePermissions";
import { isSingleSiteRole } from "../utils/singleSiteRole";

interface CompanyAndSiteAssignmentProps {
  control: Control<UpdateUserPayload>;
  errors: FieldErrors<UpdateUserPayload>;
  isEditMode?: boolean;
  isDisabled?: boolean;
}

export default function CompanyAndSiteAssignment({
  control,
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

  const primarySiteId = useWatch({
    control,
    name: "current_site_id",
  });

  const { data: sitesData, isLoading: sitesLoading } = useGetSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );
  const { data: departments, isLoading: depsLoading } = useGetDepartments({
    enabled: checkPermission("departments.view_list"),
  });
  const { data: companiesData, isLoading: companiesLoading } = useGetCompanies(
    {},
  );

  const siteOptions =
    sitesData?.data?.data?.map((s) => ({
      label: s.name?.[lang] ?? s.name?.en,
      value: String(s.id),
    })) ?? [];

  const departmentOptions =
    departments?.map((d) => ({
      label: d.name?.[lang],
      value: String(d.id),
    })) ?? [];

  const companyOptions =
    companiesData?.data?.data?.map((c) => ({
      label: c.name,
      value: String(c.id),
    })) ?? [];

  const isAdmin = role === "admin";
  const isSiteManager = role === "site_manager";
  const singleSite = isSingleSiteRole(role);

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
                    field.onChange(val ? Number(val) : undefined);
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
                    multiple={!singleSite}
                    options={siteOptions}
                    placeholder={t("add_user.company_site.select_site", {
                      defaultValue: "Select Sites",
                    })}
                    loading={sitesLoading}
                    disabled={isDisabled}
                    value={field.value?.map(String) || []}
                    onValueChange={(details) => {
                      const picked = details.value.map(Number);
                      const newIds = singleSite ? picked.slice(-1) : picked;
                      field.onChange(newIds);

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
                  {singleSite && (
                    <Text fontSize="xs" color="fg.muted">
                      {t("add_user.company_site.one_site_hint", {
                        defaultValue:
                          "A technician or client works at one site only.",
                      })}
                    </Text>
                  )}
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
                                    colorPalette={isPrimary ? "white" : "brand"}
                                    aria-label="Set as primary"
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
                                colorPalette={isPrimary ? "white" : "red"}
                                aria-label="Remove site"
                                onClick={() => {
                                  const newIds = (field.value || []).filter(
                                    (i: number) => i !== id,
                                  );
                                  field.onChange(newIds);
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
        {/* department */}
        {isSiteManager ? (
          // select multiple departments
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
                    disabled={isDisabled}
                    value={
                      Array.isArray(field.value) ? field.value.map(String) : []
                    }
                    onValueChange={(details) => {
                      const newIds = details.value.map(Number);
                      field.onChange(newIds);
                    }}
                  />
                  {errors.department_ids && (
                    <Text fontSize="xs" color="red.500">
                      {errors.department_ids.message}
                    </Text>
                  )}
                </VStack>
              )}
            />
            {/* selected departments items*/}
            <HStack flexWrap="wrap" gap={2}>
              {selectedDepartmentIds?.map((id) => {
                const department = departmentOptions.find(
                  (o) => Number(o.value) === id,
                );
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
                        <Text fontSize="sm">{department?.label}</Text>
                        <IconButton
                          aria-label="Remove selection"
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
        ) : (
          // select single department
          <Controller
            name="department_id"
            control={control}
            render={({ field }) => (
              <VStack w="full" align="start" gap="1">
                <BaseSelect
                  options={[
                    {
                      label: t("add_user.company_site.select_department", {
                        defaultValue: "Select Department",
                      }),
                      value: "",
                    },
                    ...departmentOptions,
                  ]}
                  placeholder={t("add_user.company_site.select_department", {
                    defaultValue: "Select Department",
                  })}
                  loading={depsLoading}
                  disabled={isDisabled}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(details) => {
                    const val = details.value[0];
                    field.onChange(val ? Number(val) : undefined);
                  }}
                />
                {errors.department_id && (
                  <Text fontSize="xs" color="red.500">
                    {errors.department_id.message}
                  </Text>
                )}
              </VStack>
            )}
          />
        )}
      </VStack>
    </BaseCard>
  );
}
