import { Badge, Box, HStack, Table, Text, VStack } from "@chakra-ui/react";
import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useGetDepartments } from "@/dashboard/users/hooks/departmentsQueries";
import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";
import ActionButtons from "../ActionButtons";
import { useDepartmentCompanies } from "../DepartmentSettings/useDepartmentCompanies";
import SettingsSearch from "../SettingsSearch";
import AddDepartment from "./AddDepartment";
import DeleteDepartment from "./DeleteDepartment";
import EditDepartment from "./EditDepartment";
import { groupDepartments } from "./departmentGroups";

/** The departments, under their company for a super admin, with what each one holds. */
export default function DepartmentsList() {
  const { t } = useTranslation("settings");
  const { checkPermission } = usePermissions();
  const { isSuperAdmin, companyOptions, companyName } = useDepartmentCompanies();
  const [search, setSearch] = useState("");
  const [companyId, setCompanyId] = useState("");
  const [toEdit, setToEdit] = useState<DepartmentsTypes | null>(null);
  const [toDelete, setToDelete] = useState<DepartmentsTypes | null>(null);

  const { data: departments, isLoading } = useGetDepartments();
  const groups = useMemo(
    () =>
      groupDepartments(departments, {
        search,
        companyId,
        companyName: (id) => companyOptions.find((option) => option.value === String(id))?.label,
      }),
    [departments, search, companyId, companyOptions],
  );

  return (
    <BaseCard>
      <HStack justify="space-between" gap={3} flexWrap="wrap" py={4}>
        <HStack gap={3} flexWrap="wrap" flex="1">
          <SettingsSearch value={search} onChange={setSearch} label={t("departments.search")} />
          {isSuperAdmin && (
            <Box w={{ base: "full", md: "260px" }}>
              <BaseSelect
                size="sm"
                placeholder={t("departments.all_companies")}
                options={[{ label: t("departments.all_companies"), value: "" }, ...companyOptions]}
                value={companyId ? [companyId] : []}
                onValueChange={(details) => setCompanyId(details.value[0] ?? "")}
              />
            </Box>
          )}
        </HStack>
        <PermissionGuard permission="departments.create">
          <AddDepartment />
        </PermissionGuard>
      </HStack>

      {isLoading ? (
        <BaseLoader minH="200px" w="full" />
      ) : groups.length === 0 ? (
        <Text fontSize="sm" color="fg.muted" textAlign="center" py={8}>
          {search.trim() !== "" ? t("list.no_match", { search: search.trim() }) : t("departments.empty")}
        </Text>
      ) : (
        <VStack align="stretch" gap={6}>
          {groups.map((group) => (
            <Box as="section" key={group.companyId ?? "none"}>
              {isSuperAdmin && (
                <Text as="h3" fontSize="sm" fontWeight="bold" mb={2}>
                  {companyName(group.companyId) ?? `#${group.companyId}`}{" "}
                  <Text as="span" fontWeight="normal" color="fg.muted">
                    ({group.departments.length})
                  </Text>
                </Text>
              )}
              <DepartmentsTable
                departments={group.departments}
                onEdit={checkPermission("departments.edit") ? setToEdit : undefined}
                onDelete={checkPermission("departments.delete") ? setToDelete : undefined}
              />
            </Box>
          ))}
        </VStack>
      )}

      <EditDepartment isOpen={!!toEdit} setIsOpen={(open) => !open && setToEdit(null)} department={toEdit} />
      <DeleteDepartment isOpen={!!toDelete} setIsOpen={(open) => !open && setToDelete(null)} department={toDelete} />
    </BaseCard>
  );
}

function DepartmentsTable({
  departments,
  onEdit,
  onDelete,
}: {
  departments: DepartmentsTypes[];
  onEdit?: (department: DepartmentsTypes) => void;
  onDelete?: (department: DepartmentsTypes) => void;
}) {
  const { t, i18n } = useTranslation("settings");
  const lang = i18n.language as "ar" | "en";

  return (
    <Table.ScrollArea borderWidth="1px" borderColor="border.muted" rounded="md">
      {/* Fixed widths, so the columns of every company line up. */}
      <Table.Root size="sm" tableLayout="fixed" minW="760px">
        <Table.Header>
          <Table.Row>
            <Table.ColumnHeader w="30%">{t("departments.columns.name")}</Table.ColumnHeader>
            <Table.ColumnHeader w="12%">{t("departments.form.code")}</Table.ColumnHeader>
            <Table.ColumnHeader w="12%">{t("departments.form.class")}</Table.ColumnHeader>
            <Table.ColumnHeader w="16%">{t("departments.form.categories")}</Table.ColumnHeader>
            <Table.ColumnHeader w="8%">{t("departments.users")}</Table.ColumnHeader>
            <Table.ColumnHeader w="12%">{t("departments.columns.sites")}</Table.ColumnHeader>
            <Table.ColumnHeader w="10%" />
          </Table.Row>
        </Table.Header>
        <Table.Body>
          {departments.map((department) => {
            const name = department.name?.[lang] || department.name?.en;
            const sites = department.site_ids?.length ?? 0;
            return (
              <Table.Row key={department.id}>
                <Table.Cell>
                  <HStack gap={2}>
                    <Text fontWeight="semibold" truncate title={name}>
                      {name}
                    </Text>
                    {department.active === false && (
                      <Badge variant="subtle" colorPalette="orange">
                        {t("departments.inactive")}
                      </Badge>
                    )}
                  </HStack>
                </Table.Cell>
                <Table.Cell>{department.code || "—"}</Table.Cell>
                <Table.Cell>
                  {department.service_class === 1
                    ? t("departments.class_short.soft")
                    : department.service_class === 2
                      ? t("departments.class_short.hard")
                      : "—"}
                </Table.Cell>
                <Table.Cell title={department.categories?.map((c) => c.name?.[lang] || c.name?.en).join(", ")}>
                  {department.categories?.length ?? 0}
                </Table.Cell>
                <Table.Cell>{department.users_count ?? 0}</Table.Cell>
                <Table.Cell>
                  {sites > 0 ? sites : <Text color="fg.warning">{t("departments.no_site")}</Text>}
                </Table.Cell>
                <Table.Cell>
                  <HStack justify="flex-end">
                    <ActionButtons
                      name={name}
                      onEdit={onEdit ? { onClick: () => onEdit(department) } : undefined}
                      onDelete={onDelete ? { onClick: () => onDelete(department) } : undefined}
                    />
                  </HStack>
                </Table.Cell>
              </Table.Row>
            );
          })}
        </Table.Body>
      </Table.Root>
    </Table.ScrollArea>
  );
}
