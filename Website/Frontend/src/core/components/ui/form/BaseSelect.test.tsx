import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { act, cleanup, render, screen, waitFor } from "@testing-library/react";
import { useEffect, useState } from "react";
import { Controller, useForm, useWatch } from "react-hook-form";
import { afterEach, describe, expect, it, vi } from "vitest";
import BaseSelect from "./BaseSelect";

// CC-26: a required field with one choice is picked by itself and dimmed.
vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
afterEach(cleanup);

const one = [{ label: "North Site", value: "1" }];
const two = [...one, { label: "South Site", value: "2" }];
const show = (ui: React.ReactNode) =>
  render(<ChakraProvider value={defaultSystem}>{ui}</ChakraProvider>);
const input = (name = "Pick") => screen.getByPlaceholderText<HTMLInputElement>(name);
const settle = () => act(() => new Promise((done) => setTimeout(done, 30)));

function Field({
  start = [],
  ...props
}: { start?: string[] } & Omit<React.ComponentProps<typeof BaseSelect>, "value">) {
  const [value, setValue] = useState<string[]>(start);
  return (
    <BaseSelect placeholder="Pick" {...props} value={value} onValueChange={(e) => setValue(e.value)} />
  );
}

describe("a drop-down with one choice", () => {
  it("is picked and dimmed on a required field", async () => {
    show(<Field autoSelectSingle options={one} />);
    await waitFor(() => expect(input().value).toBe("North Site"));
    expect(input().disabled).toBe(true);
  });

  it("does not count the empty 'Select...' row as a choice", async () => {
    show(<Field autoSelectSingle options={[{ label: "Select", value: "" }, ...one]} />);
    await waitFor(() => expect(input().value).toBe("North Site"));
  });

  it("is left alone on filters and optional fields", async () => {
    show(<Field options={one} />);
    await settle();
    expect(input().value).toBe("");
    expect(input().disabled).toBe(false);
  });

  it("is left alone with several choices, or while the list is loading", async () => {
    show(<Field autoSelectSingle options={two} />);
    show(<Field autoSelectSingle loading options={one} placeholder="Loading" />);
    await settle();
    expect(input().value).toBe("");
    expect(input().disabled).toBe(false);
    expect(input("Loading").value).toBe("");
  });

  it("keeps a saved value that is not in the list, and leaves the field open", async () => {
    const onValueChange = vi.fn();
    show(
      <BaseSelect autoSelectSingle placeholder="Pick" options={one} value={["9"]} onValueChange={onValueChange} />,
    );
    await settle();
    expect(onValueChange).not.toHaveBeenCalled();
    expect(input().disabled).toBe(false);
  });

  it("opens again when the list grows", async () => {
    const view = show(<Field autoSelectSingle options={one} />);
    await waitFor(() => expect(input().disabled).toBe(true));
    view.rerender(
      <ChakraProvider value={defaultSystem}>
        <Field autoSelectSingle options={two} />
      </ChakraProvider>,
    );
    expect(input().disabled).toBe(false);
    expect(input().value).toBe("North Site");
  });

  it("is picked even when the form clears the field as its parent changes", async () => {
    // As on the new request: every new department clears the category.
    function Form() {
      const { control, setValue, reset } = useForm({ defaultValues: { department: "", category: "" } });
      const department = useWatch({ control, name: "department" });
      const category = useWatch({ control, name: "category" });
      useEffect(() => setValue("category", ""), [department, setValue]);
      return (
        <>
          <button onClick={() => setValue("department", "7")}>department</button>
          <button onClick={() => reset({ department: "7", category: "" })}>reset</button>
          <output>{category}</output>
          {department && (
            <Controller
              control={control}
              name="category"
              render={({ field }) => (
                <BaseSelect
                  autoSelectSingle
                  placeholder="Pick"
                  options={one}
                  value={field.value ? [field.value] : []}
                  onValueChange={(e) => field.onChange(e.value[0] ?? "")}
                />
              )}
            />
          )}
        </>
      );
    }
    show(<Form />);
    act(() => screen.getByText("department").click());
    await waitFor(() => expect(screen.getByRole("status").textContent).toBe("1"));
    act(() => screen.getByText("reset").click());
    await settle();
    expect(screen.getByRole("status").textContent).toBe("1");
    expect(input().value).toBe("North Site");
  });
});

describe("a drop-down with several choices", () => {
  it("has a name for a screen reader when nothing is written beside it", () => {
    show(<Field options={two} start={["1"]} placeholder={undefined} inputLabel="Rows on each page" />);
    expect(screen.getByRole("combobox", { name: "Rows on each page" })).toBeTruthy();
  });

  it("shows the chosen names", () => {
    show(<Field multiple options={two} start={["1", "2"]} />);
    expect(input("North Site, South Site")).toBeTruthy();
  });
});
