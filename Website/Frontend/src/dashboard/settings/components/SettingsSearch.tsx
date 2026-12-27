import { Input, InputGroup } from "@chakra-ui/react";
import { LuSearch } from "react-icons/lu";

/** The search box above a settings list. */
export default function SettingsSearch({
  value,
  onChange,
  label,
}: {
  value: string;
  onChange: (value: string) => void;
  label: string;
}) {
  return (
    <InputGroup startElement={<LuSearch />} maxW={{ base: "full", md: "360px" }}>
      <Input
        size="sm"
        type="search"
        aria-label={label}
        placeholder={label}
        value={value}
        onChange={(event) => onChange(event.target.value)}
      />
    </InputGroup>
  );
}
